import importlib.util,unittest,stat
from contextlib import nullcontext
from pathlib import Path
from tempfile import TemporaryDirectory
from types import SimpleNamespace
from unittest.mock import patch
spec=importlib.util.spec_from_file_location('incremental',Path(__file__).with_name('incremental-ionos.py'))
m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
class Tests(unittest.TestCase):
    def test_hash_and_state(self):
        attrs=SimpleNamespace(st_size=5,st_mtime=12)
        digest=m.sha(b'hello')
        row={**m.fingerprint(attrs),'sha256':digest}
        self.assertTrue(m.state_matches(row,attrs,digest))
        self.assertFalse(m.state_matches(row,attrs,m.sha(b'other')))
        self.assertFalse(m.state_matches(row,SimpleNamespace(st_size=5,st_mtime=13),digest))
        self.assertFalse(m.state_matches({},attrs,digest))
    def test_scope(self):
        for p in ('index.html','assets/blog/example.webp','robots.txt','kontakt.html'):self.assertEqual(m.safe_path(p),p)
        for p in ('../wp-config.php','/assets/a.js','assets/../../config.php','assets/.hidden','api/contact.php','config.php'):
            with self.assertRaises(RuntimeError):m.safe_path(p)
    def test_exact_locale_release_scope(self):
        routes={str(i):{'tr':'/sayfa-'+str(i)+'/','en':'/page-'+str(i)+'/'} for i in range(122)}
        expected={lang+pair[lang]+'index.html':'/'+lang+pair[lang] for pair in routes.values() for lang in ('tr','en')}
        manifest={'pages':['index.html',*expected],'localeRoutes':expected}
        with self.assertRaisesRegex(RuntimeError,'not enabled'):
            m.locale_release_paths(manifest,routes)
        approved=m.locale_release_paths(manifest,routes,enabled=True)
        self.assertEqual(len(approved),244)
        de_only={'de':'/webdesign/webdesign-fuer-fotografen','tr':None,'en':None}
        extra_routes={**routes,'webdesign-fotografen':de_only}
        extra_manifest={**manifest,'pages':manifest['pages']+['webdesign-fotografen.html']}
        self.assertEqual(m.locale_release_paths(extra_manifest,extra_routes,enabled=True),expected)
        with self.assertRaises(RuntimeError):
            m.locale_release_paths(manifest,extra_routes,enabled=True)
        for malformed in ({**de_only,'en':'/new/'},{'de':de_only['de'],'tr':None},{**de_only,'de':'/../unsafe'}):
            with self.assertRaises(RuntimeError):
                m.locale_release_paths(extra_manifest,{**routes,'webdesign-fotografen':malformed},enabled=True)
        self.assertEqual(m.safe_path('tr/sayfa-0/index.html',approved),'tr/sayfa-0/index.html')
        self.assertEqual(m.public_path('tr/sayfa-0/index.html',approved),'/tr/sayfa-0/')
        for p in ('tr/unknown/index.html','tr/../index.html','en/.secret/index.html','tr/index.php','angebot/index.html','intern/index.html'):
            with self.assertRaises(RuntimeError):m.safe_path(p,approved)
        with self.assertRaises(RuntimeError):
            m.locale_release_paths({**manifest,'pages':manifest['pages'][:-1]},routes,enabled=True)
        with self.assertRaises(RuntimeError):
            m.locale_release_paths({**manifest,'pages':manifest['pages']+['tr/extra/index.html']},routes,enabled=True)
        with self.assertRaises(RuntimeError):
            m.locale_release_paths({**manifest,'localeRoutes':{**expected,'tr/sayfa-0/index.html':'/tr/wrong/'}},routes,enabled=True)
        self.assertEqual(m.locale_release_paths({'pages':['index.html','kontakt.html']}),{})
    def test_google_verification_url(self):
        name=m.GOOGLE_VERIFICATION
        self.assertEqual(m.safe_path(name),name)
        self.assertEqual(m.public_path(name,{}),'/'+name)
        with patch.object(m,'get',return_value=(200,{} if m.PRODUCTION else {'X-Robots-Tag':'noindex'},b'google-site-verification: '+name.encode())):
            self.assertTrue(m.public_matches(name,m.sha(b'google-site-verification: '+name.encode()),{}))
    def test_public_url(self):
        self.assertEqual(m.public_path('kontakt.html',{'kontakt.html':'/kontakt'}),'/kontakt')
        self.assertEqual(m.public_path('assets/a b.webp',{}),'/assets/a%20b.webp')
    def test_cache_policy(self):
        self.assertFalse(m.cache_enabled(b'# stock preview'))
        self.assertTrue(m.cache_enabled(b'\n'.join(m.CACHE_MARKERS)))
        with self.assertRaisesRegex(RuntimeError,'Incomplete'):
            m.cache_enabled(m.CACHE_MARKERS[0])
    def test_verify_cache_headers(self):
        with TemporaryDirectory() as temp:
            asset=Path(temp)/'styles.css'
            data=b'.example { color: black; }'
            asset.write_bytes(data)
            files={'assets/styles.sha256-'+m.sha(data)+'.css':asset}
            cache_headers={'X-Robots-Tag':'noindex','Cache-Control':'private, max-age=3600, immutable'}
            html=(200,{'Cache-Control':'no-store'},b'')
            with patch.object(m,'get',side_effect=[(200,cache_headers,data),html]):
                m.verify_cache_policy(files)
            with patch.object(m,'get',return_value=(200,{**cache_headers,'Cache-Control':'public, max-age=3600, immutable'},data)):
                with self.assertRaisesRegex(RuntimeError,'private cache'):
                    m.verify_cache_policy(files)
            with patch.object(m,'get',side_effect=[(200,cache_headers,data),(200,cache_headers,b'')]):
                with self.assertRaisesRegex(RuntimeError,'HTML lost no-store'):
                    m.verify_cache_policy(files)
class MemoryHandle:
    def __init__(self,store,path):
        self.store,self.path=store,path
        self.store[path]=bytearray()
    def __enter__(self):return self
    def __exit__(self,*args):return False
    def set_pipelined(self,value):pass
    def write(self,data):self.store[self.path].extend(data)
    def flush(self):pass
class MemorySFTP:
    def __init__(self):self.files={}
    def open(self,path,mode):return MemoryHandle(self.files,path)
    def chmod(self,path,mode):pass
    def posix_rename(self,source,target):self.files[target]=self.files.pop(source)
    def rename(self,source,target):self.files[target]=self.files.pop(source)
    def remove(self,path):self.files.pop(path,None)
class UploadVerificationTests(unittest.TestCase):
    def test_deferred_verification_writes_atomically_without_sftp_readback(self):
        sftp=MemorySFTP()
        with patch.object(m,'read',side_effect=AssertionError('SFTP readback should be deferred to HTTPS verification')):
            m.put(sftp,'assets/test.webp',b'new-image',False,0o644,verify=False)
        self.assertEqual(bytes(sftp.files['assets/test.webp']),b'new-image')
        self.assertFalse(any(name.startswith('.creaid-upload-') for name in sftp.files))
    def test_default_put_keeps_both_remote_readbacks(self):
        sftp=MemorySFTP()
        with patch.object(m,'read',side_effect=[b'new-image',b'new-image']) as remote_read:
            m.put(sftp,'assets/test.webp',b'new-image',False,0o644)
        self.assertEqual(remote_read.call_count,2)

class ParallelAssetTests(unittest.TestCase):
    def test_new_assets_use_independent_channels_and_verified_writes(self):
        paths = [f"assets/fingerprint-{index}.css" for index in range(5)]
        workers = [object() for _ in range(3)]
        expected = {path: SimpleNamespace(read_bytes=lambda: b"data") for path in paths}
        channels = iter(workers)
        with patch.object(m, "put") as write:
            result = m.put_new_immutable(paths, expected, lambda: nullcontext(next(channels)))
        self.assertEqual(result, set(paths))
        for index, path in enumerate(paths):
            write.assert_any_call(workers[index % 3], path, b"data", False, 0o644, verify=True)

    def test_channel_setup_failure_falls_back_before_writes(self):
        def unavailable():
            raise OSError("test")
        with patch.object(m, "put") as write:
            self.assertEqual(m.put_new_immutable(["a", "b"], {}, unavailable), set())
        write.assert_not_called()

class ComponentFastTests(unittest.TestCase):
    def test_pointer_only_and_existing_pages(self):
        a=b'Rules [E=CREAID_SSI_RELEASE:'+b'a'*64+b']'
        b=b'Rules [E=CREAID_SSI_RELEASE:'+b'b'*64+b']'
        rows={'index.html':SimpleNamespace(st_mode=stat.S_IFREG|0o644)}
        self.assertTrue(m.component_plan_allowed(a,b,['index.html','.htaccess'],{'index.html'},rows))
        self.assertFalse(m.component_plan_allowed(a,b+b' changed',['index.html','.htaccess'],{'index.html'},rows))
        self.assertFalse(m.component_plan_allowed(a,b,['assets/x.css','.htaccess'],{'index.html'},rows))
        self.assertFalse(m.component_plan_allowed(a,b,['other.html','.htaccess'],{'other.html'},rows))
        self.assertFalse(m.component_plan_allowed(a,b,['index.html'],{'index.html'},rows))

    def test_parallel_fallbacks_backup_before_write_and_wait(self):
        paths=['a.html','b.html','c.html']
        expected={p:SimpleNamespace(read_bytes=lambda:b'new') for p in paths}
        rows={p:SimpleNamespace(st_mode=stat.S_IFREG|0o644) for p in paths}
        backup={};applied=[]
        written=set()
        def read_back(worker,path,*args):return b'new' if path in written else b'old'
        def assert_backup(worker,path,data,*args,**kwargs):
            self.assertEqual(backup[path],(b'old',0o644))
            self.assertIn(path,applied)
            if path=='b.html':raise IOError('injected write error')
            written.add(path)
        with patch.object(m,'read',side_effect=read_back),patch.object(m,'put',side_effect=assert_backup):
            with self.assertRaises(IOError):
                m.put_component_fallbacks(paths,expected,rows,lambda:nullcontext(object()),backup,applied)
        self.assertEqual(set(applied),set(paths))
        self.assertEqual(set(backup),set(paths))

    def test_channel_failure_preserves_serial_fallback(self):
        def unavailable():raise OSError('unavailable')
        with patch.object(m,'put') as write:
            self.assertEqual(m.put_component_fallbacks(['a','b'],{}, {}, unavailable,{},[]),set())
            write.assert_not_called()

if __name__=='__main__':unittest.main()
