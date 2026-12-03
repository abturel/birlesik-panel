(function(root){'use strict';
const day=s=>new Date(s+'T12:00:00Z'),iso=d=>d.toISOString().slice(0,10),add=(s,n)=>{const d=day(s);d.setUTCDate(d.getUTCDate()+n);return iso(d);};
function monthShift(m,n){const d=day(m+'-01');d.setUTCMonth(d.getUTCMonth()+n);return iso(d).slice(0,7);}
function week(s){const d=day(s),offset=(d.getUTCDay()+6)%7;const start=add(s,-offset);return {start,end:add(start,6)};}
function cells(m){const first=m+'-01',start=week(first).start;const next=monthShift(m,1)+'-01',end=add(next,-1);const count=Math.ceil((((day(end)-day(start))/86400000)+1)/7)*7;return Array.from({length:count},(_,i)=>add(start,i));}
function sum(items){return {amount:items.reduce((s,x)=>s+(x.amount_kurus===null?0:Number(x.amount_kurus)),0),unknown:items.filter(x=>x.amount_kurus===null).length,count:items.length};}
function remaining(items,start,end){return sum(items.filter(x=>!x.paid_at&&x.due_date>=start&&x.due_date<=end));}
function plan(items,item){const list=items.filter(x=>String(x.plan_id)===String(item.plan_id)).sort((a,b)=>Number(a.installment_no)-Number(b.installment_no));return {list,pending:list.filter(x=>!x.paid_at),paid:list.filter(x=>x.paid_at),finite:item.frequency!=='monthly'};}
function due(start,index){const m=monthShift(start.slice(0,7),index),last=Number(add(monthShift(m,1)+'-01',-1).slice(8)),d=Math.min(Number(start.slice(8)),last);return m+'-'+String(d).padStart(2,'0');}
const api={due,add,week,cells,monthShift,sum,remaining,plan};root.PaymentCalendar=api;if(typeof module!=='undefined')module.exports=api;
})(typeof globalThis!=='undefined'?globalThis:window);
