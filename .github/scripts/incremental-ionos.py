"""Incremental IONOS preview deployment. No deletion of live content or PHP changes.
The protected state accelerates subsequent runs; a missing/changed state entry is
verified against actual bytes. Only the dedicated preview is writable.
"""
import concurrent.futures
from contextlib import ExitStack
import hashlib
import json
import os
import posixpath
import re
import stat
from threading import Lock
from time import perf_counter
import uuid
from pathlib import Path
from urllib.request import Request,build_opener,HTTPRedirectHandler
from urllib.error import HTTPError
from urllib.parse import quote

STATE='.creaid-deploy-state.json'
GOOGLE_VERIFICATION='googlebe886e4ffe949365.html'
PRODUCTION=os.environ.get('CREAID_IONOS_PRODUCTION')=='1'
ORIGIN='https://creaid-media.de' if PRODUCTION else 'https://vorschau.creaid-media.de'

def robots_header_ok(headers):
    blocked='noindex' in headers.get('X-Robots-Tag','').lower()
    return not blocked if PRODUCTION else blocked
MAX_STATE=2*1024*1024
CACHE_MARKERS=(b'BEGIN CREAID PERFORMANCE ENGINE',b'BEGIN CREAID PREVIEW HOST CACHE')
SSI_POINTER=b'[E=CREAID_SSI_RELEASE:'
FINGERPRINTED_ASSET=re.compile(r'\.sha256-[a-f0-9]{64}\.(?:css|js|mjs|webp|avif|png|jpg|jpeg|gif|svg|woff2|woff|ico)$')
class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs):return None
def require(ok,msg):
    if not ok:raise RuntimeError(msg)
def cache_enabled(rules):
    engine,hosting=(marker in rules for marker in CACHE_MARKERS)
    require(engine==hosting,'Incomplete preview cache policy; no changes.')
    return engine
def sha(data):return hashlib.sha256(data).hexdigest()

def locale_release_paths(manifest, language_routes=None, *, enabled=False):
    """Validate the exact nested route inventory; never allow a prefix wildcard.
    The default production and preview callers do not opt in."""
    pages=manifest.get('pages')
    require(isinstance(pages,list) and all(isinstance(p,str) for p in pages),'Invalid page manifest.')
    require(len(pages)==len(set(pages)) and 'index.html' in pages,'Invalid or duplicate pages.')
    nested={p for p in pages if '/' in p}
    require(all(re.fullmatch(r'[a-z0-9-]+\.html',p) for p in pages if '/' not in p),'Invalid flat HTML path.')
    if not enabled:
        require(not nested and not manifest.get('localeRoutes'),'Multilingual release not enabled.')
        return {}
    require(isinstance(language_routes,dict),'Missing authoritative language inventory.')
    expected={}
    for key,pair in language_routes.items():
        require(isinstance(pair,dict) and {'tr','en'}<=pair.keys(),'Invalid language inventory entry.')
        if pair['tr'] is None and pair['en'] is None:
            # Explicitly German-only entries cannot authorize any nested upload.
            require(isinstance(key,str) and re.fullmatch(r'[a-z0-9-]+',key) and key+'.html' in pages,
                    'Missing German-only manifest page.')
            require(isinstance(pair.get('de'),str) and re.fullmatch(r'/(?:[a-z0-9-]+(?:/[a-z0-9-]+)*)?',pair['de']),
                    'Invalid German-only canonical route.')
            continue
        for lang in ('tr','en'):
            href=pair[lang]
            require(isinstance(href,str) and re.fullmatch(r'/(?:[a-z0-9-]+/)*',href),'Invalid canonical language route.')
            file=lang+href+'index.html'
            require(file not in expected,'Duplicate canonical language route.')
            expected[file]='/'+lang+href
    require(len(expected)==244,'Incomplete language inventory.')
    require(nested==set(expected) and manifest.get('localeRoutes')==expected,'Nested page inventory mismatch.')
    return expected

def safe_path(path, approved_locale_paths=()):
    require(isinstance(path,str) and not path.startswith('/') and all(p not in ('','.','..') and not p.startswith('.') for p in path.split('/')),'Invalid managed path.')
    require(path in ('robots.txt','index.html','sitemap.xml') or re.fullmatch(r'[a-z0-9-]+\.html',path) or path.startswith('assets/') or (path in approved_locale_paths and re.fullmatch(r'(?:tr|en)/(?:[a-z0-9-]+/)*index\.html',path)),'Unmanaged path.')
    return path
def fingerprint(a):
    return {'size':a.st_size,'mtime':a.st_mtime}
def state_matches(row,attrs,digest):
    return isinstance(row,dict) and row.get('sha256')==digest and row.get('size')==attrs.st_size and row.get('mtime')==attrs.st_mtime
def read(sftp,path,limit=None):
    a=sftp.lstat(path)
    require(stat.S_ISREG(a.st_mode),'Unsafe remote file: '+path)
    if limit is not None:require(a.st_size<=limit,'Remote file too large: '+path)
    with sftp.open(path,'rb') as f:
        if a.st_size>32768:
            try:f.prefetch(a.st_size, max_concurrent_requests=32)
            except TypeError:f.prefetch(a.st_size)
        data=f.read(a.st_size+1)
    require(len(data)==a.st_size,'Remote file changed during read: '+path)
    return data
def load_state(sftp,root, *, complete=False):
    if STATE not in root:return {}
    require(stat.S_ISREG(root[STATE].st_mode),'Unsafe deployment state.')
    try:
        obj=json.loads(read(sftp,STATE,MAX_STATE))
        if obj.get('version')==1 and isinstance(obj.get('files'),dict):return obj if complete else obj['files']
    except (ValueError,AttributeError):pass
    return {}
def get(url):
    req=Request(url,headers={'Accept-Encoding':'identity','Cache-Control':'no-cache','User-Agent':'CreAid-Incremental-Verification/1.0'})
    try:r=build_opener(NoRedirect).open(req,timeout=25)
    except HTTPError as e:r=e
    with r:return r.status,r.headers,r.read()
def public_path(path,route_urls):
    return route_urls.get(path,'/'+quote(path,safe='/-_.~'))
def public_matches(path,digest,route_urls):
    try:
        code,headers,body=get(ORIGIN+public_path(path,route_urls))
        return code==200 and robots_header_ok(headers) and sha(body)==digest
    except Exception:return False
def verify_cache_policy(expected):
    asset=next((name for name in expected if name.startswith('assets/') and FINGERPRINTED_ASSET.search(name)),None)
    require(asset is not None,'Missing fingerprinted preview asset.')
    code,headers,body=get(ORIGIN+public_path(asset,{}))
    policy={part.strip().lower() for part in headers.get('Cache-Control','').split(',')}
    require(code==200 and sha(body)==sha(expected[asset].read_bytes()) and robots_header_ok(headers)
            and {'private','max-age=3600','immutable'}<=policy and not {'no-store','public'}&policy,
            'Preview fingerprint or private cache policy verification failed.')
    code,headers,_=get(ORIGIN+'/')
    require(code==200 and 'no-store' in headers.get('Cache-Control','').lower(),'Preview HTML lost no-store.')
def ensure_dirs(sftp,relative,dirs):
    if relative in dirs:return
    ensure_dirs(sftp,posixpath.dirname(relative) or '.',dirs)
    try:a=sftp.lstat(relative)
    except FileNotFoundError:sftp.mkdir(relative);a=sftp.lstat(relative)
    require(stat.S_ISDIR(a.st_mode),'Unsafe remote directory: '+relative)
    dirs.add(relative)
def put(sftp,path,data,exists,mode=None,verify=True):
    temp=posixpath.join(posixpath.dirname(path),'.creaid-upload-'+uuid.uuid4().hex)
    renamed=False
    try:
        with sftp.open(temp,'wx') as f:
            if mode is not None:sftp.chmod(temp,mode)
            if hasattr(f,'set_pipelined'):f.set_pipelined(True)
            f.write(data);f.flush()
        if verify:require(sha(read(sftp,temp))==sha(data),'Temporary upload content differs: '+path)
        if exists:sftp.posix_rename(temp,path)
        else:sftp.rename(temp,path)
        renamed=True
        if verify:require(sha(read(sftp,path))==sha(data),'Installed bytes differ: '+path)
    finally:
        if not renamed:
            try:sftp.remove(temp)
            except OSError:pass
def put_new_immutable(paths, expected, open_worker):
    """Pre-stage new fingerprinted assets with one SFTP channel per worker."""
    if len(paths) < 2 or open_worker is None:
        return set()
    count = min(3, len(paths))
    with ExitStack() as stack:
        try:
            workers = [stack.enter_context(open_worker()) for _ in range(count)]
        except Exception as error:
            print(f"Parallel SFTP setup unavailable ({type(error).__name__}); using the existing channel.", flush=True)
            return set()

        def write_batch(worker, batch):
            for path in batch:
                put(worker, path, expected[path].read_bytes(), False, 0o644, verify=True)

        with concurrent.futures.ThreadPoolExecutor(max_workers=count) as pool:
            futures = [pool.submit(write_batch, worker, paths[index::count]) for index, worker in enumerate(workers)]
            for future in futures:
                future.result()
    return set(paths)


def component_plan_allowed(rules, candidate, changed, pages, rows):
    """Only an existing pinned release with an unchanged shell/routing policy qualifies."""
    pointer = re.compile(rb'\[E=CREAID_SSI_RELEASE:[a-f0-9]{64}\]')
    if len(pointer.findall(rules)) != 1 or len(pointer.findall(candidate)) != 1:
        return False
    if pointer.sub(b'RELEASE_POINTER', rules) != pointer.sub(b'RELEASE_POINTER', candidate):
        return False
    return bool(changed) and '.htaccess' in changed and all(
        rel in pages and rel in rows and stat.S_ISREG(rows[rel].st_mode)
        for rel in changed if rel != '.htaccess'
    )


def put_component_fallbacks(paths, expected, rows, open_worker, backup, applied):
    """Write existing static fallback HTML on separate channels, before pointer activation.

    All workers settle before any error propagates to the caller's existing rollback.
    Each path is backed up and recorded before its atomic replacement.
    """
    if len(paths) < 2 or open_worker is None:
        return set()
    count = min(3, len(paths))
    lock = Lock()
    with ExitStack() as stack:
        try:
            workers = [stack.enter_context(open_worker()) for _ in range(count)]
        except Exception as error:
            stack.close()
            print(f"Component channel setup unavailable ({type(error).__name__}); using serial fallback", flush=True)
            return set()

        def batch(worker, paths):
            for rel in paths:
                old = (read(worker, rel), stat.S_IMODE(rows[rel].st_mode))
                with lock:
                    backup[rel] = old
                    applied.append(rel)
                candidate = expected[rel].read_bytes()
                put(worker, rel, candidate, True, old[1], verify=False)
                # Active SSI HTTPS responses cannot verify the hidden static fallback bytes.
                require(read(worker,rel,len(candidate))==candidate,'Static fallback byte mismatch: '+rel)

        with concurrent.futures.ThreadPoolExecutor(max_workers=count) as pool:
            futures = [pool.submit(batch, worker, paths[index::count])
                       for index, worker in enumerate(workers)]
            for future in futures:
                future.result()
    return set(paths)


def deploy(sftp,files,dist,manifest,mode='apply', *, open_worker=None, ssi=None, quick_components=False):
    started=perf_counter()
    require(mode in ('apply','audit'),'Invalid incremental mode.')
    expected={p.relative_to(dist).as_posix():p for p in files}
    # Locale support stays disabled until the reviewed release pipeline explicitly opts in.
    multilingual=PRODUCTION and os.environ.get('CREAID_MULTILINGUAL_RELEASE')=='1'
    language_routes=json.loads(Path('src/_data/languageRoutes.json').read_text()) if multilingual else None
    locale_urls=locale_release_paths(manifest,language_routes,enabled=multilingual)
    require(set(locale_urls)<=set(expected),'Missing managed locale files.')
    for rel in expected:
        if rel!='.htaccess':safe_path(rel,locale_urls)
    require('kontakt.html' in expected and 'assets/agency-pages.js' in expected,'Contact files missing.')
    # Keep the deployed spam protection intact even if an old build is selected.
    require(b'data-sitekey="0x4AAAAAAGUfI4b2efonPTdb"' in expected['kontakt.html'].read_bytes() and b'turnstile_token' in expected['assets/agency-pages.js'].read_bytes(),'Build would remove Turnstile.')
    root={a.filename:a for a in sftp.listdir_attr('.')}
    require(not any(x in root for x in ('wp-admin','wp-content','wp-includes','wp-config.php')),'WordPress detected.')
    require('api' in root and stat.S_ISDIR(root['api'].st_mode),'Contact API directory missing.')
    api=sftp.listdir_attr('api')
    require(len(api)==1 and api[0].filename=='contact.php' and stat.S_ISREG(api[0].st_mode),'Unexpected API contents.')
    old_pages={n for n in root if re.fullmatch(r'[a-z0-9-]+\.html',n)}
    require(not old_pages-set(manifest['pages'])-{GOOGLE_VERIFICATION},'Obsolete HTML routes: explicit clean release required.')
    listings = {}
    def list_directory(parent):
        if parent not in listings:
            listings[parent] = sftp.listdir_attr(parent)
        return listings[parent]
    def check_locale_dir(parent):
        for entry in list_directory(parent):
            path=parent+'/'+entry.filename
            if stat.S_ISDIR(entry.st_mode):check_locale_dir(path)
            else:require(stat.S_ISREG(entry.st_mode) and path in locale_urls,'Unexpected existing locale file: '+path)
    for lang in ('tr','en'):
        if lang in root:
            require(stat.S_ISDIR(root[lang].st_mode),'Unsafe locale directory.')
            check_locale_dir(lang)
    rules=read(sftp,'.htaccess',1024*1024)
    current_ssi=SSI_POINTER in rules
    require(not current_ssi or ssi is not None,'Active SSI routing requires a verified SSI payload.')
    if ssi is not None:
        payload,stage_ssi=ssi
        require(PRODUCTION and multilingual, 'SSI deployment requires multilingual production.')
        require((payload/'rollback.htaccess').read_bytes()==expected['.htaccess'].read_bytes(),
                'SSI payload was prepared from a different artifact.')
        active_rules=payload/'activate.htaccess'
        require(active_rules.read_bytes().count(SSI_POINTER)==1,'Invalid candidate SSI routing pointer.')
        expected['.htaccess']=active_rules
    cached=cache_enabled(rules)
    require(PRODUCTION or b'CREAID PRODUCTION INDEXING' not in rules,'Production policy active; preview deployment forbidden.')
    if PRODUCTION:
        require(b'CREAID PRODUCTION INDEXING' in expected['.htaccess'].read_bytes(),'Missing production candidate policy.')
        code,_,body=get(ORIGIN+'/')
        require(code==200 and sha(body)==sha(read(sftp,'index.html')),'Main domain does not serve this dedicated installation; no writes.')
    require(cached==cache_enabled(expected['.htaccess'].read_bytes()),'Candidate would change the active preview cache mode; no changes.')
    require(rules.startswith(b'# Generated from scripts/routes.mjs; preview only') and b'AuthType' not in rules and b'AuthUserFile' not in rules,'Unexpected existing routing policy; no changes.')
    rows={}
    dirs={'.'}
    parents={posixpath.dirname(p) or '.' for p in expected}
    for parent in list(parents):
        while parent!='.':
            parent=posixpath.dirname(parent) or '.';parents.add(parent)
    for parent in sorted(parents,key=lambda p:(p.count('/'),p)):
        if parent=='.':listing=root
        else:
            ancestor=posixpath.dirname(parent) or '.'
            if ancestor not in dirs:continue
            a=rows.get(parent)
            if a is None:continue
            require(stat.S_ISDIR(a.st_mode),'Unsafe remote asset directory: '+parent)
            dirs.add(parent)
            listing={a.filename:a for a in list_directory(parent)}
        for name,a in listing.items():rows[posixpath.join(parent,name) if parent!='.' else name]=a
    previous_state=load_state(sftp,root,complete=True)
    prior=previous_state.get('files',{})
    prior_ssi=previous_state.get('ssiFiles',{})
    if not isinstance(prior_ssi,dict):prior_ssi={}
    digests={rel:sha(p.read_bytes()) for rel,p in expected.items()}
    # Always verify security-critical files against actual bytes.
    critical={'.htaccess','kontakt.html','assets/agency-pages.js','datenschutz.html','index.html'}
    if GOOGLE_VERIFICATION in expected:critical.add(GOOGLE_VERIFICATION)
    route_data=json.loads(Path('src/_data/routes.json').read_text())
    route_urls={k+'.html':v for k,v in route_data.items()}
    route_urls.update(locale_urls)
    changed=[];uncertain=[];trusted=0
    for rel,p in expected.items():
        a=rows.get(rel)
        if a is None:changed.append(rel);continue
        require(stat.S_ISREG(a.st_mode),'Unsafe managed target: '+rel)
        if a.st_size!=p.stat().st_size:changed.append(rel);continue
        if rel=='.htaccess':
            if sha(rules)!=digests[rel]:changed.append(rel)
        elif rel not in critical and state_matches(prior.get(rel),a,digests[rel]):
            trusted+=1
        else:uncertain.append(rel)
    # First-run bootstrap reads existing served bytes in parallel, not a full SFTP re-upload.
    # SFTP is the fallback for non-served files or any uncertain/mismatching HTTPS result.
    with concurrent.futures.ThreadPoolExecutor(max_workers=8) as pool:
        checks=dict(zip(uncertain,pool.map(lambda p:public_matches(p,digests[p],route_urls),uncertain)))
    for rel in uncertain:
        if not checks[rel] and sha(read(sftp,rel))!=digests[rel]:changed.append(rel)
    immutable_assets={rel for rel in expected if cached and rel.startswith('assets/') and FINGERPRINTED_ASSET.search(rel)}
    require(not immutable_assets.intersection(rows,changed),'Existing fingerprint differs; no changes.')
    changed.sort(key=lambda p:(2 if p=='.htaccess' else 1 if p.endswith('.html') else 0,p=='index.html',p))
    total_bytes=sum(expected[p].stat().st_size for p in expected)
    changed_bytes=sum(expected[p].stat().st_size for p in changed)
    summary={'totalFiles':len(expected),'changedFiles':len(changed),'unchangedFiles':len(expected)-len(changed),'manifestFastPath':trusted,'totalBytes':total_bytes,'uploadBytes':changed_bytes,'mode':mode}
    print('INCREMENTAL_PLAN '+json.dumps(summary),flush=True)
    for p in changed:print('CHANGED '+p,flush=True)
    if mode=='audit' and changed:
        raise RuntimeError('Audit found differences; no site files modified.')
    # Protect manifest before ever storing it; current routing denies dot-prefixed deployment files.
    if STATE in root:
        code,_,_=get(ORIGIN+'/'+STATE)
        require(code==403,'Deployment state not denied over HTTPS.')
    fast_component = bool(quick_components and ssi is not None and current_ssi and
                          mode=='apply' and component_plan_allowed(rules,expected['.htaccess'].read_bytes(),
                                                                  changed,set(manifest['pages']),rows))
    print('SSI_COMPONENT_ROUTE '+('fast' if fast_component else 'standard'),flush=True)
    backup={}
    applied=[]
    verified_new_assets=set()
    parallel_written=set()
    ssi_state=prior_ssi
    planning_done=perf_counter()
    try:
        if ssi is not None and mode=='apply':
            stage_start=perf_counter()
            # Trust previously byte-verified immutable files with matching remote metadata.
            # CREAID_IONOS_FULL_VERIFY=1 reads every existing file back again.
            full_verify=os.environ.get('CREAID_IONOS_FULL_VERIFY')=='1'
            ssi_state=stage_ssi(sftp,payload,open_worker,None if full_verify else prior_ssi)
            require(isinstance(ssi_state,dict),'SSI stage did not return verified inventory.')
            print('SSI_STAGE_SECONDS '+str(round(perf_counter()-stage_start,2)),flush=True)
        if fast_component:
            fallback_start=perf_counter()
            parallel_written=put_component_fallbacks([p for p in changed if p!='.htaccess'],
                                                     expected,rows,open_worker,backup,applied)
            print('SSI_FALLBACK_PARALLEL '+json.dumps({'files':len(parallel_written),
                  'seconds':round(perf_counter()-fallback_start,2)}),flush=True)
        if open_worker:
            # New immutable assets have no consumers yet. Finish them before touching live pages.
            new_immutable = [rel for rel in changed if rel in immutable_assets and rel not in rows]
            if len(new_immutable) >= 2:
                for rel in new_immutable:
                    ensure_dirs(sftp, posixpath.dirname(rel), dirs)
                verified_new_assets.update(put_new_immutable(new_immutable, expected, open_worker))
        for rel in changed:
            if rel in verified_new_assets or rel in parallel_written:
                continue
            path=expected[rel]
            ensure_dirs(sftp,posixpath.dirname(rel) or '.',dirs)
            a=rows.get(rel)
            backup[rel]=(read(sftp,rel),stat.S_IMODE(a.st_mode)) if a is not None else None
            applied.append(rel)
            put(sftp,rel,path.read_bytes(),a is not None,backup[rel][1] if a is not None else 0o644,verify=False)
            if rel in immutable_assets:verified_new_assets.add(rel)
        writes_done=perf_counter()
        # Check every changed public URL plus security-critical contact/home/privacy files.
        verify_paths=set(changed).union(critical)-{'.htaccess'}
        if ssi is not None and '.htaccess' in changed:
            verify_paths.update(route_urls)
        with concurrent.futures.ThreadPoolExecutor(max_workers=8) as pool:
            results=list(pool.map(lambda p:(p,public_matches(p,digests[p],route_urls)),sorted(verify_paths)))
        require(all(ok for _,ok in results),'HTTPS mismatch: '+', '.join(p for p,ok in results if not ok))
        if cached:verify_cache_policy(expected)
        if PRODUCTION:
            if b'BEGIN CREAID CANONICAL HOST' in expected['.htaccess'].read_bytes():
                for variant in ('http://creaid-media.de','http://www.creaid-media.de','https://www.creaid-media.de'):
                    path='/webdesign?qa=1'
                    variant_code,variant_headers,_=get(variant+path)
                    require(variant_code==301 and variant_headers.get('Location')==ORIGIN+path,
                            'Canonical host redirect verification failed: '+variant)
                print('CANONICAL_HOST_REDIRECTS_VERIFIED',flush=True)
            try:
                preview_code,preview_headers,preview_body=get('https://vorschau.creaid-media.de/')
            except Exception:
                preview_code,preview_headers,preview_body=0,{},b''
            if preview_code==200 and sha(preview_body)==digests['index.html']:
                require('noindex' in preview_headers.get('X-Robots-Tag','').lower(),'Preview alias lost noindex.')
                print('PREVIEW_ALIAS_NOINDEX_VERIFIED',flush=True)
            else:
                print('PREVIEW_SEPARATE_INSTALLATION_NOT_MANAGED',flush=True)
        code,headers,body=get(ORIGIN+'/api/contact.php')
        require(code==405 and json.loads(body)=={'ok':False,'status':'method'} and 'no-store' in headers.get('Cache-Control',''),'Contact endpoint or cache policy changed.')
        if ssi is not None:
            for namespace in ('creaid-ssi-pages','creaid-ssi-parts','creaid-ssi-objects'):
                code,_,_=get(ORIGIN+'/'+namespace+'/')
                require(code==403,'SSI namespace exposure: '+namespace)
            code,headers,_=get(ORIGIN+'/')
            require(code==200 and headers.get('ETag') is None and headers.get('Last-Modified') is None,
                    'SSI page served with static cache validators.')
        if changed:
            for rel in changed:rows[rel]=sftp.lstat(rel)
        current={p:{**fingerprint(rows[p]),'sha256':digests[p]} for p in expected}
        state_obj={'version':1,'files':current}
        if ssi is not None and ssi_state:state_obj['ssiFiles']=ssi_state
        state=json.dumps(state_obj,sort_keys=True,separators=(',',':')).encode()
        require(len(state)<MAX_STATE,'State too large.')
        if STATE not in root or state_obj!=previous_state:
            backup[STATE]=(read(sftp,STATE,MAX_STATE),stat.S_IMODE(root[STATE].st_mode)) if STATE in root else None
            applied.append(STATE)
            put(sftp,STATE,state,STATE in root,0o600)
        code,_,_=get(ORIGIN+'/'+STATE)
        require(code==403,'Deployment state not denied.')
    except Exception:
        for rel in reversed(applied):
            old=backup[rel]
            if rel in verified_new_assets:continue
            if old is None:
                try:sftp.remove(rel)
                except FileNotFoundError:pass
            else:put(sftp,rel,old[0],True,old[1])
        print('INCREMENTAL_ROLLBACK_COMPLETE',flush=True)
        raise
    print('INCREMENTAL_TIMING '+json.dumps({'planningSeconds':round(planning_done-started,2),'writeSeconds':round(writes_done-planning_done,2),'verificationSeconds':round(perf_counter()-writes_done,2),'totalSeconds':round(perf_counter()-started,2)}),flush=True)
    print('INCREMENTAL_SUCCESS '+json.dumps({**summary,'httpsVerified':True,'contactEndpointPreserved':True,'previewCacheEnabled':cached,'productionChanged':PRODUCTION}),flush=True)
