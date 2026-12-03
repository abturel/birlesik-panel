document.addEventListener("DOMContentLoaded",function(){
const panels={todo:document.getElementById("panel-todo"),payment:document.getElementById("panel-payment")};
Object.keys(panels).forEach(k=>{if(localStorage.getItem("panel_"+k)==="hidden"){panels[k]?.classList.add("hidden")}});
window.togglePanel=function(k){
const p=panels[k];if(!p)return;
p.classList.toggle("hidden");
localStorage.setItem("panel_"+k,p.classList.contains("hidden")?"hidden":"visible");
};
});