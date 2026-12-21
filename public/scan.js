(() => {
 const form=document.querySelector('[data-scan]');
 if(!form)return;
 const video=form.querySelector('video'), button=form.querySelector('[data-camera]'), note=form.querySelector('small');
 const text=(ar,en)=>document.documentElement.lang==='ar'?ar:en;
 let timer,epoch=0;
 const stop=()=>{
    epoch++;
    clearTimeout(timer);
    video.srcObject?.getTracks().forEach(t=>t.stop());
    video.srcObject=null;
    video.hidden=true;
    button.disabled=false;
    button.textContent=text('مسح بالكاميرا','Scan with camera');
 };
 const fallback=()=>{stop();note.textContent=text('تعذر المسح. أدخل الرمز يدويًا أو تحقق من إذن الكاميرا والاتصال الآمن.','Use manual entry, or check camera permission and HTTPS.');};
 window.addEventListener('pagehide',stop);
 document.addEventListener('visibilitychange',()=>{if(document.hidden)stop();});
 form.addEventListener('submit',stop);
 button.onclick=async()=>{
    if(video.srcObject)return stop();
    const current=++epoch;
    button.disabled=true;note.textContent='';
    try{
      if(!navigator.mediaDevices?.getUserMedia)return fallback();
      if(!window.jsQR)await new Promise((resolve,reject)=>{
         const s=document.createElement('script');s.src='/jsQR.js';s.onload=resolve;s.onerror=reject;document.head.append(s);
      });
      if(current!==epoch)return;
      const stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'},width:{ideal:720}},audio:false});
      if(current!==epoch){stream.getTracks().forEach(t=>t.stop());return;}
      video.srcObject=stream;video.hidden=false;
      await video.play();button.disabled=false;button.textContent=text('إيقاف','Stop');
      const c=document.createElement('canvas'),ctx=c.getContext('2d',{willReadFrequently:true});
      const start=Date.now();
      const read=()=>{
        if(current!==epoch)return;
        try {
          if(Date.now()-start>60000)return fallback();
          const size=Math.min(video.videoWidth,video.videoHeight);
          c.width=c.height=Math.min(size,520);
          ctx.drawImage(video,(video.videoWidth-size)/2,(video.videoHeight-size)/2,size,size,0,0,c.width,c.height);
          const code=window.jsQR(ctx.getImageData(0,0,c.width,c.height).data,c.width,c.height,{inversionAttempts:'dontInvert'});
          if(code && /^[a-f0-9]{32}$/i.test(code.data)){
             stop();form.elements.card.value=code.data;form.requestSubmit();return;
          }
          timer=setTimeout(read,350);
        }catch{fallback();}
      };
      read();
    }catch{fallback();}
 };
})();
