/* V4: slot-based perspective carousel. Photos never share a slot. */
(() => {
 const stage=document.getElementById('gv-stage'),toggle=document.getElementById('gv-motion-toggle'),reset=document.getElementById('gv-motion-reset');
 if(!stage||!toggle||!reset)return;
 const items=[...stage.querySelectorAll('.gv-orbit-item')]; if(items.length!==3)return;
 const reduce=matchMedia('(prefers-reduced-motion: reduce)');
 let active=0,paused=reduce.matches,pointerId=null,startX=0,timer=0,busy=false,version=0,animations=[];
 const pauseIcon='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5v14M15 5v14"/></svg>';
 const playIcon='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 11 7-11 7Z"/></svg>';
 const normalize=n=>(n+3)%3;
 function draw(){items.forEach((item,i)=>{const offset=normalize(i-active);item.dataset.slot=offset===0?'center':offset===1?'right':'left';});}
 function sync(){toggle.setAttribute('aria-pressed',String(paused));toggle.setAttribute('aria-label',paused?'Play rotation':'Pause rotation');toggle.innerHTML=paused?playIcon:pauseIcon;}
 function schedule(){clearTimeout(timer);if(!paused&&!busy&&pointerId===null)timer=setTimeout(()=>step(1),3500);}
 function cancelMotion(){version++;animations.forEach(a=>a.cancel());animations=[];busy=false;}
 async function step(direction){
   if(busy)return;clearTimeout(timer);busy=true;const token=++version;
   const next=normalize(active+direction);
   if(!reduce.matches&&typeof items[0].animate==='function'){
     animations=items.map(item=>item.animate([{opacity:1,scale:'1',rotate:'y 0deg'},{opacity:0,scale:'.82',rotate:`y ${direction*28}deg`}],{duration:220,easing:'ease-in',fill:'forwards'}));
     await Promise.allSettled(animations.map(a=>a.finished)); if(token!==version)return;
     active=next;draw();animations.forEach(a=>a.cancel());
     animations=items.map(item=>item.animate([{opacity:0,scale:'.82',rotate:`y ${-direction*28}deg`},{opacity:1,scale:'1',rotate:'y 0deg'}],{duration:360,easing:'cubic-bezier(.2,.75,.25,1)',fill:'forwards'}));
     await Promise.allSettled(animations.map(a=>a.finished)); if(token!==version)return;
     animations.forEach(a=>a.cancel());animations=[];
   }else{active=next;draw();}
   busy=false;schedule();
 }
 toggle.addEventListener('click',()=>{paused=!paused;sync();schedule();});
 reset.addEventListener('click',()=>{clearTimeout(timer);cancelMotion();active=0;paused=true;draw();sync();});
 stage.addEventListener('pointerdown',e=>{if(e.button!==0)return;pointerId=e.pointerId;startX=e.clientX;clearTimeout(timer);stage.setPointerCapture(e.pointerId);});
 stage.addEventListener('pointermove',e=>{if(e.pointerId!==pointerId||busy)return;const dx=e.clientX-startX;if(Math.abs(dx)>=45){startX=e.clientX;step(dx<0?1:-1);}});
 function finish(e){if(e.pointerId!==pointerId)return;pointerId=null;schedule();}
 stage.addEventListener('pointerup',finish);stage.addEventListener('pointercancel',finish);stage.addEventListener('lostpointercapture',finish);
 stage.addEventListener('keydown',e=>{if(e.key==='ArrowRight'||e.key==='ArrowLeft'){e.preventDefault();paused=true;sync();step(e.key==='ArrowRight'?1:-1);}});
 reduce.addEventListener('change',e=>{if(e.matches){paused=true;clearTimeout(timer);cancelMotion();draw();sync();}});
 draw();sync();schedule();
})();
