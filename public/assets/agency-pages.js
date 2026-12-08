(() => {
  'use strict';
  const contactLanguage=['tr','en'].includes(document.documentElement.lang)?document.documentElement.lang:'de';
  const contactStrings={"tr":{"SCHLIESSEN ×":"KAPAT ×","MENÜ ☰":"MENÜ ☰","Ich interessiere mich für das Paket ":"İlgilendiğim paket: ","Die Sicherheitsprüfung konnte nicht geladen werden. Bitte versuchen Sie es erneut oder nutzen Sie E-Mail.":"Güvenlik kontrolü yüklenemedi. Tekrar deneyin veya e-posta kullanın.","Die Sicherheitsprüfung ist abgelaufen. Bitte erneut versuchen.":"Güvenlik kontrolünün süresi doldu. Tekrar deneyin.","Die Sicherheitsprüfung ist momentan nicht verfügbar. Bitte erneut versuchen oder E-Mail nutzen.":"Güvenlik kontrolü şu anda kullanılamıyor. Tekrar deneyin veya e-posta kullanın.","Die Sicherheitsprüfung konnte nicht gestartet werden. Bitte laden Sie die Seite neu.":"Güvenlik kontrolü başlatılamadı. Sayfayı yeniden yükleyin.","Die Sicherheitsprüfung konnte nicht geladen werden. Bitte prüfen Sie Ihren Browser oder nutzen Sie E-Mail.":"Güvenlik kontrolü yüklenemedi. Tarayıcınızı kontrol edin veya e-posta kullanın.","Projektanfrage CreAid-Media: ":"CreAid-Media proje talebi: ","Allgemein":"Genel","Name: ":"Ad: ","E-Mail: ":"E-posta: ","Unternehmen: ":"İşletme: ","Telefon: ":"Telefon: ","Leistung: ":"Hizmet: ","Projektbeschreibung:":"Proje açıklaması:","Anfrage senden ↗":"Talebi gönder ↗","Ein paar Angaben genügen für den Einstieg. Beschreiben Sie kurz Ihr Vorhaben. Alternativ erreichen Sie uns telefonisch oder per E-Mail.":"Başlangıç için birkaç bilgi yeterlidir. Projenizi kısaca açıklayın. Alternatif olarak bize telefonla veya e-postayla ulaşabilirsiniz.","Ihr E-Mail-Programm wird geöffnet. Bitte die Nachricht dort noch selbst absenden.":"E-posta uygulamanız açılıyor. Mesajı oradan kendiniz gönderin.","Sicherheitsprüfung läuft … Bitte bestätigen Sie gegebenenfalls das sichtbare Prüfkästchen.":"Güvenlik kontrolü devam ediyor … Gerekirse görünen kutuyu onaylayın.","Die Sicherheitsprüfung konnte nicht abgeschlossen werden. Bitte erneut versuchen oder E-Mail nutzen.":"Güvenlik kontrolü tamamlanamadı. Tekrar deneyin veya e-posta kullanın.","Anfrage wird gesendet\nIhre Daten werden sicher übermittelt.":"Talep gönderiliyor\nVerileriniz güvenli biçimde iletiliyor.","Anfrage erfolgreich versendet.\nVielen Dank für Ihre Nachricht. Wir melden uns schnellstmöglich bei Ihnen.":"Talebiniz başarıyla gönderildi.\nMesajınız için teşekkür ederiz. En kısa sürede size ulaşacağız.","Die Sicherheitsprüfung ist abgelaufen oder fehlgeschlagen. Bitte erneut bestätigen.":"Güvenlik kontrolünün süresi doldu veya başarısız oldu. Tekrar onaylayın.","Ihre Anfrage wird bereits verarbeitet. Bitte warten Sie kurz, bevor Sie es erneut versuchen.":"Talebiniz zaten işleniyor. Tekrar denemeden önce kısa bir süre bekleyin.","Bitte prüfen Sie Ihre Angaben. Ihre Nachricht wurde nicht versendet.":"Bilgilerinizi kontrol edin. Mesajınız gönderilmedi.","Zu viele Anfragen. Bitte warten Sie einige Minuten oder nutzen Sie die E-Mail-Alternative.":"Çok fazla talep gönderildi. Birkaç dakika bekleyin veya e-posta seçeneğini kullanın.","Der Versand konnte nicht bestätigt werden. Ihre Angaben bleiben erhalten. Alternativ können Sie eine E-Mail vorbereiten.":"Gönderim doğrulanamadı. Bilgileriniz korunur. Alternatif olarak e-posta hazırlayabilirsiniz.","Der Versand konnte nicht bestätigt werden. Bitte nicht sofort erneut senden, um doppelte Nachrichten zu vermeiden. Ihre Angaben bleiben erhalten.":"Gönderim doğrulanamadı. Yinelenen mesajları önlemek için hemen tekrar göndermeyin. Bilgileriniz korunur.","Die Sicherheitsprüfung konnte nicht neu gestartet werden. Bitte nutzen Sie E-Mail.":"Güvenlik kontrolü yeniden başlatılamadı. Lütfen e-posta kullanın.","Sicherheitsprüfung wird geladen …":"Güvenlik kontrolü yükleniyor …"},"en":{"SCHLIESSEN ×":"CLOSE ×","MENÜ ☰":"MENU ☰","Ich interessiere mich für das Paket ":"I am interested in the package ","Die Sicherheitsprüfung konnte nicht geladen werden. Bitte versuchen Sie es erneut oder nutzen Sie E-Mail.":"The security check could not load. Please try again or use email.","Die Sicherheitsprüfung ist abgelaufen. Bitte erneut versuchen.":"The security check has expired. Please try again.","Die Sicherheitsprüfung ist momentan nicht verfügbar. Bitte erneut versuchen oder E-Mail nutzen.":"The security check is currently unavailable. Please try again or use email.","Die Sicherheitsprüfung konnte nicht gestartet werden. Bitte laden Sie die Seite neu.":"The security check could not start. Please reload the page.","Die Sicherheitsprüfung konnte nicht geladen werden. Bitte prüfen Sie Ihren Browser oder nutzen Sie E-Mail.":"The security check could not load. Please check your browser or use email.","Projektanfrage CreAid-Media: ":"CreAid-Media project enquiry: ","Allgemein":"General","Name: ":"Name: ","E-Mail: ":"Email: ","Unternehmen: ":"Company: ","Telefon: ":"Phone: ","Leistung: ":"Service: ","Projektbeschreibung:":"Project description:","Anfrage senden ↗":"Send enquiry ↗","Ein paar Angaben genügen für den Einstieg. Beschreiben Sie kurz Ihr Vorhaben. Alternativ erreichen Sie uns telefonisch oder per E-Mail.":"A few details are enough to get started. Briefly describe your project. Alternatively, contact us by phone or email.","Ihr E-Mail-Programm wird geöffnet. Bitte die Nachricht dort noch selbst absenden.":"Your email application will open. Please send the message yourself.","Sicherheitsprüfung läuft … Bitte bestätigen Sie gegebenenfalls das sichtbare Prüfkästchen.":"Security check in progress … Please confirm the visible checkbox if necessary.","Die Sicherheitsprüfung konnte nicht abgeschlossen werden. Bitte erneut versuchen oder E-Mail nutzen.":"The security check could not be completed. Please try again or use email.","Anfrage wird gesendet\nIhre Daten werden sicher übermittelt.":"Sending enquiry\nYour data is being transmitted securely.","Anfrage erfolgreich versendet.\nVielen Dank für Ihre Nachricht. Wir melden uns schnellstmöglich bei Ihnen.":"Enquiry sent successfully.\nThank you for your message. We will get back to you as soon as possible.","Die Sicherheitsprüfung ist abgelaufen oder fehlgeschlagen. Bitte erneut bestätigen.":"The security check has expired or failed. Please confirm again.","Ihre Anfrage wird bereits verarbeitet. Bitte warten Sie kurz, bevor Sie es erneut versuchen.":"Your enquiry is already being processed. Please wait briefly before trying again.","Bitte prüfen Sie Ihre Angaben. Ihre Nachricht wurde nicht versendet.":"Please check your details. Your message was not sent.","Zu viele Anfragen. Bitte warten Sie einige Minuten oder nutzen Sie die E-Mail-Alternative.":"Too many requests. Please wait a few minutes or use the email alternative.","Der Versand konnte nicht bestätigt werden. Ihre Angaben bleiben erhalten. Alternativ können Sie eine E-Mail vorbereiten.":"Sending could not be confirmed. Your details are retained. Alternatively, prepare an email.","Der Versand konnte nicht bestätigt werden. Bitte nicht sofort erneut senden, um doppelte Nachrichten zu vermeiden. Ihre Angaben bleiben erhalten.":"Sending could not be confirmed. Please do not resend immediately to avoid duplicate messages. Your details are retained.","Die Sicherheitsprüfung konnte nicht neu gestartet werden. Bitte nutzen Sie E-Mail.":"The security check could not restart. Please use email.","Sicherheitsprüfung wird geladen …":"Loading security check …"}};
  const contactText=text=>contactStrings[contactLanguage]?.[text]??text;
  const tracks=[...document.querySelectorAll('.a-track:not(.sp-track)')];
  const root=document.documentElement;
  const reduce=window.CreAidMotion?.reduced || matchMedia('(prefers-reduced-motion: reduce)');
  const clamp=n=>Math.min(1,Math.max(0,n));
  const smooth=(a,b,t)=>{let z=clamp((t-a)/(b-a));return z*z*(3-2*z)};
  const lerp=(a,b,t)=>a+(b-a)*t;
  const menu=document.querySelector('#agencyMenu');
  const nav=document.querySelector('#agencyLinks');
  if(menu&&nav){menu.addEventListener('click',()=>{
    const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',String(open));menu.textContent=open?contactText("SCHLIESSEN ×"):contactText("MENÜ ☰");
  });nav.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{nav.classList.remove('open');menu.setAttribute('aria-expanded','false');menu.textContent=contactText("MENÜ ☰")}));}
  let raf=0;
  function draw(){raf=0;if(reduce.matches)return;
    let easingActive=false;
    const vh=window.innerHeight;
    tracks.forEach(track=>{
      if(getComputedStyle(track.firstElementChild).position!=='sticky')return;
      const box=track.getBoundingClientRect();
      if(box.bottom < -vh*.2 || box.top > vh*1.2)return;
      const travel=Math.max(1,track.offsetHeight-vh);
      const target=clamp(-box.top/travel);
      const sample=window.CreAidAdaptiveScroll?.progress(track,target) || {value:target,pending:false};
      const raw=sample.value,k=clamp(raw/.9); // 90/10 hold
      easingActive ||= sample.pending;
      track.style.setProperty('--a-progress',`${Math.round(raw*100)}%`);
      const percent=track.querySelector('[data-percent]');if(percent)percent.textContent=`${Math.round(raw*100).toString().padStart(2,'0')} %`;
      track.querySelectorAll('[data-step]').forEach((node,i)=>{
        const start=.02+i*.235,end=start+.19;
        const r=smooth(start,end,k);
        node.style.opacity=String(.035+.965*r);
        node.style.transform=`translate3d(${(i%2?34:-34)*(1-r)}px,${45*(1-r)}px,0) scale(${lerp(.955,1,r)})`;
      });
      track.querySelectorAll('[data-reveal]').forEach((node,i)=>{
        const start=.01+i*.20,end=start+.17;
        const r=smooth(start,end,k);
        node.style.opacity=String(.02+.98*r);
        node.style.transform=`translate3d(0,${(1-r)*35}px,0)`;
      });
      track.querySelectorAll('[data-panel]').forEach((node,i)=>{
        const start=.02+i*.245,end=start+.20;
        const r=smooth(start,end,k);
        node.style.opacity=String(.05+.95*r);
        node.style.transform=`translate3d(${(1-r)*85}px,${(1-r)*29}px,0) scale(${lerp(.92,1,r)})`;
      });
      track.querySelectorAll('[data-grow]').forEach(node=>{
        const r=smooth(.0,.82,k);node.style.transform=`scaleX(${r})`;
      });
      const active=track.querySelector('[data-active]');if(active)active.textContent=String(Math.min(3,Math.floor(k*3.0)+1)).padStart(2,'0');
    });
    if(easingActive)update();
  }
  function update(){if(!raf)raf=requestAnimationFrame(draw)}
  if(tracks.length){document.addEventListener('scroll',update,{passive:true});window.addEventListener('resize',update,{passive:true});reduce.addEventListener('change',update);update();}
  const pointer=document.querySelector('.a-cursor');
  if(pointer&&!reduce.matches&&matchMedia('(hover:hover) and (pointer:fine)').matches){document.addEventListener('pointermove',e=>{pointer.style.left=`${e.clientX}px`;pointer.style.top=`${e.clientY}px`;pointer.style.opacity='1'},{passive:true});document.addEventListener('pointerleave',()=>pointer.style.opacity='0');}
  document.querySelectorAll('[data-service]').forEach(link=>link.addEventListener('click',()=>{const sel=document.querySelector('#aService');if(sel)sel.value=link.getAttribute('data-service');}));
  const form=document.querySelector('#agencyEnquiry');
  if(form){const params=new URLSearchParams(location.search);if(params.get('service')){const sel=form.querySelector('[name="service"]');const requested=params.get('service');const legacy={'Marketing & Branding':'Digitales Marketing'};const option=[...sel.options].find(x=>x.value===(legacy[requested]||requested));if(option)sel.value=option.value;}
    const packageName=params.get('paket');const allowedPackages=["Starter","Wachstum","Dominanz","Praxis-Kompakt","Praxis-Plus","Praxis-Premium","Immo-Kompakt","Immo-Plus","Immo-Premium","Conversion-Kompakt","Conversion-Plus","Conversion-Premium","Ads Basis","Ads Aktiv","Ads Performance","Ads Start","Ads Wachstum","Ads Premium","Kompakt","Plus","Premium","Einmalige Wartung","Jahreswartung","WhatsApp-Button mit Direktverlinkung","Hinweis-Popup","Öffnungszeiten-/Verfügbarkeitsmodul","Google Maps-Einbindung","Google Business Profil-Einrichtung","FAQ-Bereich","Teamseite (allgemein)","Teamseite-Upgrade auf Einzelprofile","Blogbereich","Blog-Erweiterung","Mehrsprachigkeit"];const message=form.querySelector('[name="message"]');if(allowedPackages.includes(packageName)&&message&&!message.value)message.value=contactText("Ich interessiere mich für das Paket ")+packageName+'.\n\n';
    const direct=['https://creaid-media.de','https://vorschau.creaid-media.de'].includes(location.origin);
    const submit=form.querySelector('button[type="submit"]');
    const status=document.querySelector('#aFormMessage');
    const feedback=document.querySelector('#aContactFeedback');
    const loader=feedback?.querySelector('.cm-contact-loader');
    const MIN_CONTACT_FEEDBACK_MS=1500;
    function setFeedback(state,text){
      if(feedback)feedback.dataset.state=state;
      if(loader)loader.hidden=state!=='sending';
      status.textContent=text;
    }
    const fallback=document.querySelector('#aFormFallback');
    const hint=document.querySelector('#aFormHint');
    const intro=document.querySelector('#aFormIntro');
    let pending=false;
    const captcha=form.querySelector('#aTurnstile');
    const sitekey=direct?captcha?.dataset.sitekey:'';
    const slot=form.querySelector('#aSubmitSlot');
    let captchaToken='',widgetId=null,captchaFailed=false,challengeWait=null;
    function showVerified(verified){
      if(!sitekey)return;
      slot.classList.toggle('is-verified',verified);
      captcha.inert=verified;
      submit.disabled=pending||!verified;
    }
    function settleCaptcha(ok){
      if(challengeWait){const finish=challengeWait;challengeWait=null;finish(ok);}
    }
    function failCaptcha(text){
      captchaToken='';captchaFailed=true;showVerified(false);settleCaptcha(false);
      fallback.href=mailto(new FormData(form));fallback.hidden=false;
      status.textContent=text;
    }
    // Keep Turnstile off the initial page-load path. Load it shortly before
    // the visitor reaches the protected form, then keep the existing fail-closed flow.
    form.hidden=false;
    let turnstileLoading=false;
    function loadTurnstile(){
      if(!sitekey||turnstileLoading||widgetId!==null)return;
      turnstileLoading=true;
      slot.classList.remove('is-awaiting');
      captcha.hidden=false;
      status.textContent=contactText("Sicherheitsprüfung wird geladen …");
      slot.classList.toggle('is-compact',slot.getBoundingClientRect().width<300);
      const loadTimer=setTimeout(()=>failCaptcha(contactText("Die Sicherheitsprüfung konnte nicht geladen werden. Bitte versuchen Sie es erneut oder nutzen Sie E-Mail.")),20000);
      window.creaidTurnstileLoaded=()=>{
        clearTimeout(loadTimer);
        try{
          if(widgetId!==null)return;
          const compact=slot.getBoundingClientRect().width<300;
          slot.classList.toggle('is-compact',compact);
          widgetId=window.turnstile.render('#aTurnstile',{sitekey,action:'contact',theme:'dark',language:contactLanguage,size:compact?'compact':'flexible',appearance:'always',
            callback:token=>{const wasFailed=captchaFailed;captchaToken=token;captchaFailed=false;showVerified(true);if(!pending)status.textContent='';if(wasFailed&&!pending)fallback.hidden=true;settleCaptcha(true);},
            'expired-callback':()=>{captchaToken='';showVerified(false);},
            'timeout-callback':()=>failCaptcha(contactText("Die Sicherheitsprüfung ist abgelaufen. Bitte erneut versuchen.")),
            'error-callback':code=>{console.warn('Turnstile challenge error:',String(code));failCaptcha(contactText("Die Sicherheitsprüfung ist momentan nicht verfügbar. Bitte erneut versuchen oder E-Mail nutzen."));}
          });
        }catch(error){console.warn('Turnstile render failed:',error?.message||'unknown');failCaptcha(contactText("Die Sicherheitsprüfung konnte nicht gestartet werden. Bitte laden Sie die Seite neu."));}
      };
      if(window.turnstile?.render){window.creaidTurnstileLoaded();return;}
      const script=document.createElement('script');
      script.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=creaidTurnstileLoaded';
      script.async=true;
      script.onerror=()=>{clearTimeout(loadTimer);failCaptcha(contactText("Die Sicherheitsprüfung konnte nicht geladen werden. Bitte prüfen Sie Ihren Browser oder nutzen Sie E-Mail."));};
      document.head.appendChild(script);
    }
    if(sitekey){
      slot.classList.add('is-protected','is-awaiting');
      showVerified(false);
      if('IntersectionObserver' in window){
        const turnstileObserver=new IntersectionObserver(entries=>{
          if(entries.some(entry=>entry.isIntersecting)){turnstileObserver.disconnect();loadTurnstile();}
        },{rootMargin:'400px 0px'});
        turnstileObserver.observe(slot);
      }else loadTurnstile();
    }
    async function awaitCaptcha(){
      if(!sitekey||captchaToken)return true;
      if(!turnstileLoading&&widgetId===null)loadTurnstile();
      showVerified(false);
      if(captchaFailed&&widgetId!==null){
        captchaFailed=false;
        try{window.turnstile.reset(widgetId);}catch{return false;}
      }
      if(captchaFailed)return false;
      return new Promise(resolve=>{
        const timer=setTimeout(()=>{challengeWait=null;resolve(false);},20000);
        challengeWait=ok=>{clearTimeout(timer);resolve(ok);};
      });
    }
    function mailto(data){
      const subject=contactText("Projektanfrage CreAid-Media: ")+String(data.get('service')||contactText("Allgemein")).slice(0,80);
      const body=contactText("Name: ")+data.get('name')+'\n'+contactText("E-Mail: ")+data.get('email')+'\n'+contactText("Unternehmen: ")+(data.get('company')||'–')+'\n'+contactText("Telefon: ")+(data.get('phone')||'–')+'\n'+contactText("Leistung: ")+data.get('service')+'\n\n'+contactText('Projektbeschreibung:')+'\n'+data.get('message');
      return 'mailto:info@creaid-media.de?subject='+encodeURIComponent(subject)+'&body='+encodeURIComponent(body);
    }
    fallback.addEventListener('click',()=>{fallback.href=mailto(new FormData(form));});
    if(direct){
      submit.textContent=contactText("Anfrage senden ↗");
      // The concise required-fields and privacy line is shared by both form modes.
      intro.textContent=contactText("Ein paar Angaben genügen für den Einstieg. Beschreiben Sie kurz Ihr Vorhaben. Alternativ erreichen Sie uns telefonisch oder per E-Mail.");
    }
    form.addEventListener('submit',async e=>{
      e.preventDefault();if(pending||!form.reportValidity())return;
      const data=new FormData(form);
      if(!direct){
        status.textContent=contactText("Ihr E-Mail-Programm wird geöffnet. Bitte die Nachricht dort noch selbst absenden.");
        window.location.href=mailto(data);return;
      }
      pending=true;submit.disabled=true;slot.setAttribute('aria-busy','true');
      setFeedback('idle','');
      if(sitekey&&!captchaToken){
        status.textContent=contactText("Sicherheitsprüfung läuft … Bitte bestätigen Sie gegebenenfalls das sichtbare Prüfkästchen.");
        if(!await awaitCaptcha()||!captchaToken){
          status.textContent=contactText("Die Sicherheitsprüfung konnte nicht abgeschlossen werden. Bitte erneut versuchen oder E-Mail nutzen.");
          fallback.href=mailto(data);fallback.hidden=false;
          pending=false;showVerified(!!captchaToken);slot.removeAttribute('aria-busy');
          return;
        }
      }
      fallback.hidden=true;fallback.removeAttribute('href');
      setFeedback('sending',contactText("Anfrage wird gesendet\nIhre Daten werden sicher übermittelt."));
      const feedbackStarted=performance.now();
      let accepted=false;
      const controller=new AbortController();
      const timer=setTimeout(()=>controller.abort(),40000);
      try{
        const fields=['name','email','company','phone','service','message','website'];
        const payload=Object.fromEntries(fields.map(key=>[key,String(data.get(key)||'')]));
        if(sitekey)payload.turnstile_token=captchaToken;
        const response=await fetch('/api/contact.php',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},credentials:'same-origin',cache:'no-store',redirect:'error',signal:controller.signal,body:JSON.stringify(payload)});
        const result=await response.json();
        if(response.ok&&result.ok===true&&result.status==='accepted'){
          accepted=true;
          clearTimeout(timer);
          if(result.duplicate!==true){
            try{window.CreAidTracking?.trackLead();}catch{/* analytics cannot change accepted result */}
          }
          const remaining=Math.max(0,MIN_CONTACT_FEEDBACK_MS-(performance.now()-feedbackStarted));
          if(remaining>0)await new Promise(resolve=>setTimeout(resolve,remaining));
          form.reset();
          setFeedback('success',contactText("Anfrage erfolgreich versendet.\nVielen Dank für Ihre Nachricht. Wir melden uns schnellstmöglich bei Ihnen."));
        }else if(result.status==='captcha_required'||result.status==='captcha_invalid'){
          status.textContent=contactText("Die Sicherheitsprüfung ist abgelaufen oder fehlgeschlagen. Bitte erneut bestätigen.");
        }else if(response.status===409&&result.status==='in_progress'){
          status.textContent=contactText("Ihre Anfrage wird bereits verarbeitet. Bitte warten Sie kurz, bevor Sie es erneut versuchen.");
        }else if(response.status===422){
          status.textContent=contactText("Bitte prüfen Sie Ihre Angaben. Ihre Nachricht wurde nicht versendet.");
        }else if(response.status===429){
          status.textContent=contactText("Zu viele Anfragen. Bitte warten Sie einige Minuten oder nutzen Sie die E-Mail-Alternative.");
          fallback.href=mailto(data);fallback.hidden=false;
        }else{
          status.textContent=contactText("Der Versand konnte nicht bestätigt werden. Ihre Angaben bleiben erhalten. Alternativ können Sie eine E-Mail vorbereiten.");
          fallback.href=mailto(data);fallback.hidden=false;
        }
      }catch{
        status.textContent=contactText("Der Versand konnte nicht bestätigt werden. Bitte nicht sofort erneut senden, um doppelte Nachrichten zu vermeiden. Ihre Angaben bleiben erhalten.");
        fallback.href=mailto(data);fallback.hidden=false;
      }finally{
        clearTimeout(timer);pending=false;
        if(!accepted){if(loader)loader.hidden=true;if(feedback)feedback.dataset.state='idle';}
        if(sitekey){captchaToken='';showVerified(false);if(widgetId!==null){try{window.turnstile?.reset(widgetId);}catch{if(!accepted)failCaptcha(contactText("Die Sicherheitsprüfung konnte nicht neu gestartet werden. Bitte nutzen Sie E-Mail."));else captchaFailed=true;}}}else submit.disabled=false;
        slot.removeAttribute('aria-busy');
      }
    });
    form.hidden=false;
  }
})();
