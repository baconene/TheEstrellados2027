// Native touch momentum is retained; smooth only desktop wheel input.
export function createWeddingScroll(){
  const motion=window.matchMedia('(prefers-reduced-motion: reduce)');
  const touch=window.matchMedia('(pointer: coarse)');
  let enabled=false,frame=0,target=0,position=0,last=0;
  const clamp=value=>Math.max(0,Math.min(value,Math.max(0,document.documentElement.scrollHeight-window.innerHeight)));
  function stop(){if(frame)cancelAnimationFrame(frame);frame=0;last=0;}
  function tick(now){
    frame=0;if(!enabled||motion.matches)return;
    target=clamp(target);
    const dt=last?Math.min(50,now-last):16.7;last=now;
    const diff=target-position;
    position=Math.abs(diff)<.6?target:position+diff*(1-Math.exp(-dt/105));
    window.scrollTo({top:position,behavior:'instant'});
    if(position!==target)frame=requestAnimationFrame(tick);
  }
  function wheel(e){
    if(!enabled||motion.matches||touch.matches||e.ctrlKey||e.metaKey||e.shiftKey||!e.cancelable||Math.abs(e.deltaX)>Math.abs(e.deltaY))return;
    const el=e.target instanceof Element?e.target:null;
    if(el?.closest('dialog,textarea,select,input,[contenteditable], [data-native-scroll]'))return;
    for(let node=el;node&&node!==document.body;node=node.parentElement){
      const style=getComputedStyle(node);
      if(/auto|scroll/.test(style.overflowY)&&node.scrollHeight>node.clientHeight+1)return;
    }
    const delta=e.deltaY*(e.deltaMode===1?16:e.deltaMode===2?window.innerHeight:1);
    if(!delta)return;
    e.preventDefault();
    if(!frame){position=window.scrollY;target=position;last=0;}
    target=clamp(target+delta*.92);
    if(!frame)frame=requestAnimationFrame(tick);
  }
  function keyboard(e){if(['ArrowUp','ArrowDown','PageUp','PageDown','Home','End',' '].includes(e.key))stop();}
  function setEnabled(value){enabled=value;if(!value)stop();}
  window.addEventListener('wheel',wheel,{passive:false});
  window.addEventListener('touchstart',stop,{passive:true});
  window.addEventListener('pointerdown',stop,{passive:true});
  window.addEventListener('keydown',keyboard);
  motion.addEventListener?.('change',stop);
  return {setEnabled,destroy(){stop();window.removeEventListener('wheel',wheel);window.removeEventListener('touchstart',stop);window.removeEventListener('pointerdown',stop);window.removeEventListener('keydown',keyboard);motion.removeEventListener?.('change',stop);}};
}
