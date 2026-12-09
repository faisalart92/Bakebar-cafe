const filterBar=document.querySelector('.filters');
const filterButtons=document.querySelectorAll('.filter');

filterButtons.forEach(button=>button.addEventListener('click',()=>{
  filterButtons.forEach(b=>b.classList.remove('active'));
  button.classList.add('active');
  const filter=button.dataset.filter;
  document.querySelectorAll('.product').forEach(card=>{
    card.hidden=filter!=='all'&&card.dataset.category!==filter;
  });
}));

/* Allow category strip to move left/right with touch, mouse drag and wheel. */
if(filterBar){
  filterBar.addEventListener('wheel',event=>{
    if(Math.abs(event.deltaY)>Math.abs(event.deltaX)){
      filterBar.scrollLeft+=event.deltaY;
      event.preventDefault();
    }
  },{passive:false});

  let isDragging=false,startX=0,scrollStart=0;
  filterBar.addEventListener('pointerdown',event=>{
    if(event.pointerType==='mouse' && event.button===0){
      isDragging=true;
      startX=event.clientX;
      scrollStart=filterBar.scrollLeft;
      filterBar.classList.add('dragging');
    }
  });
  window.addEventListener('pointermove',event=>{
    if(!isDragging)return;
    filterBar.scrollLeft=scrollStart-(event.clientX-startX);
  });
  window.addEventListener('pointerup',()=>{
    isDragging=false;
    filterBar.classList.remove('dragging');
  });
}