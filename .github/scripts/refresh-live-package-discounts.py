"""Safely add the approved package-booking discount metadata to the existing live catalog only.

This migration never adds/removes services or packages and never changes prices.
It runs once when the standalone configurator is deployed, then becomes a no-op.
"""
import copy
import importlib.util
import json
import os
from pathlib import Path
import stat
import sys
import uuid
from datetime import datetime, timezone
from urllib.request import Request, urlopen

ENVELOPE=b"<?php http_response_code(404); exit; __halt_compiler(); ?>\n"
PRIVATE="intern/pricing/private"
STATE=PRIVATE+"/state.php"
ACTIVE=PRIVATE+"/published-catalog.php"
BASE="https://creaid-media.de/intern/pricing/"
class SkipMigration(Exception): pass

def require(condition,message):
    if not condition: raise RuntimeError(message)

def read_protected(sftp,path):
    require(stat.S_ISREG(sftp.lstat(path).st_mode),"Protected file missing or unsafe: "+path)
    with sftp.open(path,"rb") as f: raw=f.read(5_000_001)
    require(len(raw)<=5_000_000 and raw.startswith(ENVELOPE),"Invalid protected envelope: "+path)
    obj=json.loads(raw[len(ENVELOPE):].decode("utf-8"))
    require(isinstance(obj,dict),"Invalid protected document: "+path)
    return raw,obj

def encode_protected(obj):
    return ENVELOPE+json.dumps(obj,ensure_ascii=False,separators=(",",":"),allow_nan=False).encode("utf-8")

def write_atomic(sftp,path,raw):
    temp=path.rsplit("/",1)[0]+"/.discount-refresh-"+uuid.uuid4().hex+".php"
    try:
        with sftp.open(temp,"wb") as f: f.write(raw)
        sftp.chmod(temp,0o600)
        with sftp.open(temp,"rb") as f: require(f.read(len(raw)+1)==raw,"Staged protected bytes mismatch")
        sftp.posix_rename(temp,path)
        with sftp.open(path,"rb") as f: require(f.read(len(raw)+1)==raw,"Installed protected bytes mismatch")
    finally:
        try: sftp.remove(temp)
        except OSError: pass

def package_count(catalog):
    return sum(len(s.get("packages",[])) for s in catalog.get("services",[]))

def prepare_update(state_record,published_record):
    require(published_record.get("active") is True,"There is no active public catalog.")
    draft=state_record.get("state",{}).get("draft")
    require(isinstance(draft,dict) and isinstance(draft.get("services"),list),"Saved draft is unavailable.")
    discounts=draft.get("discounts") or {}
    if discounts.get("packageBookingApproved") is not True:
        raise SkipMigration("Package booking discount is not approved in the saved draft; no live data changed.")
    schedule=discounts.get("combination")
    require(isinstance(schedule,list) and len(schedule)==6,"Saved package booking discount schedule is invalid.")
    rates=[]
    for value in schedule:
        require(isinstance(value,(int,float)) and not isinstance(value,bool) and 0<=value<=8,"Package booking discount exceeds the approved 8% cap.")
        rates.append(float(value))
    require(rates[0]==0 and all(rates[i]>=rates[i-1] for i in range(1,6)),"Package booking discount schedule is not monotonic.")
    catalog=published_record.get("catalog")
    require(isinstance(catalog,dict) and catalog.get("schemaVersion")==3,"Unexpected live catalog schema.")
    current_discounts=catalog.get("discounts") or {}
    require(isinstance(current_discounts,dict),"Published discount metadata is malformed.")
    current_package_booking=current_discounts.get("packageBooking")
    if isinstance(current_package_booking,dict):
        current_schedule=current_package_booking.get("combination")
        if current_schedule!=schedule:
            raise SkipMigration("A different package booking schedule is already published; no live data changed.")
    else:
        current_schedule=None
    require(isinstance(catalog.get("services"),list) and catalog["services"],"The live catalog has no services.")
    draft_by_id={s.get("id"):s for s in draft["services"] if isinstance(s,dict) and isinstance(s.get("id"),str)}
    updated=copy.deepcopy(published_record)
    new_catalog=updated["catalog"]
    eligible_services=0
    flags_changed=False
    for service in new_catalog["services"]:
        source=draft_by_id.get(service.get("id"))
        require(source is not None,"A live service is missing from the saved draft; refusing partial migration.")
        require(source.get("status")=="confirmed","A live service is no longer confirmed; refusing migration.")
        source_packages={p.get("id"):p for p in source.get("packages",[]) if isinstance(p,dict)}
        has_eligible_base=False
        for package in service.get("packages",[]):
            source_package=source_packages.get(package.get("id"))
            require(source_package is not None,"A live package is missing from the saved draft; refusing migration.")
            release=source_package.get("release") or {}
            if package.get("calculator") is True:
                require(source.get("calculator") is True and release.get("calculator") is True,"A live calculator package is no longer approved; refusing migration.")
                role=release.get("role") if release.get("role") in ("base","addon") else "base"
                require(package.get("role")==role,"A live package role differs from the saved draft; refusing migration.")
                if role=="base": has_eligible_base=True
            if package.get("website") is True:
                require(source.get("website") is True and release.get("website") is True,"A live website package is no longer approved; refusing migration.")
        next_main=source.get("main") is True
        next_combo=source.get("combo") is True
        if service.get("main") is not next_main or service.get("combo") is not next_combo:
            flags_changed=True
        service["main"]=next_main
        service["combo"]=next_combo
        if service["main"] and service["combo"] and has_eligible_base:
            eligible_services+=1
    require(eligible_services>=2,"Fewer than two currently published main services qualify for the package discount.")
    if current_schedule==schedule and not flags_changed:
        raise SkipMigration("The published package booking discount and eligibility flags are already current; no live data changed.")
    old_packages=[[(p.get("id"),p.get("priceCents"),p.get("priceMode"),p.get("name")) for p in s.get("packages",[])] for s in catalog["services"]]
    new_packages=[[(p.get("id"),p.get("priceCents"),p.get("priceMode"),p.get("name")) for p in s.get("packages",[])] for s in new_catalog["services"]]
    require(old_packages==new_packages,"Package or price data changed unexpectedly.")
    new_catalog["discounts"]={**current_discounts,"packageBooking":{"combination":schedule}}
    new_catalog["discountsApplied"]=False
    now=datetime.now(timezone.utc)
    version=now.strftime("%Y%m%d-%H%M%S")+"-"+uuid.uuid4().hex[:16]
    new_catalog["version"]=version
    new_catalog["publishedAt"]=now.isoformat(timespec="seconds").replace("+00:00","Z")
    updated["revision"]=published_record.get("revision",0)  # Keep the draft-vs-live indicator accurate.
    updated["active"]=True
    return updated,{"version":version,"packages":package_count(new_catalog),"services":len(new_catalog["services"]),"eligible_services":eligible_services,"rates":rates}

def self_test():
    services=[]; draft_services=[]
    for i in range(5):
        sid=f"s{i}"
        pkg={"id":f"{sid}:p","name":"Package","priceCents":10000,"priceMode":"fixed","calculator":True,"website":True,"role":"base"}
        services.append({"id":sid,"cycle":"Einmalig","packages":[pkg]})
        draft_services.append({"id":sid,"status":"confirmed","calculator":True,"website":True,"main":True,"combo":True,"packages":[{"id":pkg["id"],"release":{"calculator":True,"website":True,"role":"base"}}]})
    state={"revision":9,"state":{"draft":{"services":draft_services,"discounts":{"packageBookingApproved":True,"combination":[0,4,5,6,7,8]}}}}
    live={"revision":8,"active":True,"catalog":{"schemaVersion":3,"version":"old","services":services,"discounts":None,"discountsApplied":False}}
    result,summary=prepare_update(state,live)
    assert summary["packages"]==5 and summary["eligible_services"]==5
    assert result["catalog"]["discounts"]["packageBooking"]["combination"]==[0,4,5,6,7,8]
    assert all(x["main"] and x["combo"] for x in result["catalog"]["services"])
    assert package_count(result["catalog"])==package_count(live["catalog"])
    assert result["catalog"]["services"][0]["packages"][0]["priceCents"]==10000
    disabled=copy.deepcopy(state);disabled["state"]["draft"]["discounts"]["packageBookingApproved"]=False
    try: prepare_update(disabled,live)
    except SkipMigration: pass
    else: raise AssertionError("Unapproved discount must not be published")
    try:
        bad=copy.deepcopy(state);bad["state"]["draft"]["discounts"]["combination"][5]=8.1
        prepare_update(bad,live)
    except RuntimeError: pass
    else: raise AssertionError("Discount above 8% must be rejected")
    same_schedule=copy.deepcopy(live);same_schedule["catalog"]["discounts"]={"packageBooking":{"combination":[0,4,5,6,7,8]}}
    refreshed,summary=prepare_update(state,same_schedule)
    assert all(x["main"] and x["combo"] for x in refreshed["catalog"]["services"])
    already=copy.deepcopy(live);already["catalog"]["discounts"]={"packageBooking":{"combination":[0,4,5,6,7,8]}}
    for service in already["catalog"]["services"]:service["main"]=True;service["combo"]=True
    try: prepare_update(state,already)
    except SkipMigration: pass
    else: raise AssertionError("Current published discount must not be rewritten")
    print("Discount metadata migration self-tests passed.",flush=True)

def main():
    spec=importlib.util.spec_from_file_location("uploader",Path(__file__).with_name("upload-ionos.py"))
    uploader=importlib.util.module_from_spec(spec);spec.loader.exec_module(uploader)
    require(os.environ.get("SFTP_USERNAME")==uploader.EXPECTED_USER and os.environ.get("SFTP_PORT")=="22" and os.environ.get("SFTP_HOST","").strip().endswith(".webspace-data.io") and bool(os.environ.get("SFTP_PASSWORD")),"Unexpected SFTP connection.")
    client=uploader.paramiko.SSHClient();client.set_missing_host_key_policy(uploader.PinnedIONOSKey())
    try:
        client.connect(os.environ["SFTP_HOST"].strip(),port=22,username=os.environ["SFTP_USERNAME"],password=os.environ["SFTP_PASSWORD"],look_for_keys=False,allow_agent=False,timeout=20,banner_timeout=20,auth_timeout=20)
        with client.open_sftp() as sftp:
            uploader.enter_preview(sftp)
            require(stat.S_ISDIR(sftp.lstat("intern/pricing/private").st_mode),"Private pricing directory missing.")
            with sftp.open("intern/pricing/private/.htaccess","rb") as f:
                require(f.read(1024).strip()==b"Require all denied","Private pricing directory is not protected.")
            state_raw,state=read_protected(sftp,STATE)
            live_raw,live=read_protected(sftp,ACTIVE)
            try:
                updated,summary=prepare_update(state,live)
            except SkipMigration as skip:
                print(str(skip),flush=True);return
            # Optimistic concurrency checks: do not overwrite a simultaneous admin save or publication.
            state_raw_now,_=read_protected(sftp,STATE)
            live_raw_now,_=read_protected(sftp,ACTIVE)
            require(state_raw_now==state_raw and live_raw_now==live_raw,"Pricing draft or live catalog changed during migration; retry safely.")
            old_version=live.get("catalog",{}).get("version")
            if old_version:
                backup_path=PRIVATE+"/catalog-version-"+str(old_version)+".php"
                try:
                    sftp.lstat(backup_path)
                except OSError:
                    write_atomic(sftp,backup_path,live_raw)
            version_path=PRIVATE+"/catalog-version-"+summary["version"]+".php"
            try:
                sftp.lstat(version_path)
            except OSError:
                write_atomic(sftp,version_path,encode_protected(updated))
            write_atomic(sftp,ACTIVE,encode_protected(updated))
            try:
                with urlopen(Request(BASE+"catalog.php?verify="+uuid.uuid4().hex,headers={"Cache-Control":"no-cache"}),timeout=20) as response:
                    require(response.status==200 and response.headers.get("Content-Type","").startswith("application/json"),"Public catalog verification failed.")
                    public=json.loads(response.read(3_000_000).decode("utf-8"))
                require(public.get("available") is True,"Public catalog is not active after metadata update.")
                published=public.get("catalog",{})
                require(published.get("version")==summary["version"],"Public catalog version mismatch.")
                require(published.get("discounts",{}).get("packageBooking",{}).get("combination")==[int(x) if float(x).is_integer() else x for x in summary["rates"]],"Public package discount schedule mismatch.")
                require(package_count(published)==summary["packages"],"Public package count changed.")
                require(sum(1 for x in published.get("services",[]) if x.get("main") is True and x.get("combo") is True)>=2,"Public package discount eligibility missing.")
            except Exception:
                write_atomic(sftp,ACTIVE,live_raw)
                raise
            print("Published package-booking discount metadata for existing live catalog only: "+str(summary["packages"])+" packages, "+str(summary["eligible_services"])+" eligible main services, schedule "+"/".join(str(int(x) if float(x).is_integer() else x) for x in summary["rates"])+"%. No services, packages, prices or additional discount rules changed.",flush=True)
    finally:
        client.close()

if __name__=="__main__":
    if "--self-test" in sys.argv:self_test()
    else:main()
