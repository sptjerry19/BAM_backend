import {film,timeline} from './kit.js';
import {createStage} from './cinema.js';
import opening from './ch1.js';

// Replace the demonstration, then append chapters in story order. Each chapter advances T.
const T=timeline(), stages=new Map();
function stage(night=true){
  if(!stages.has(night))stages.set(night,createStage({night}));
  return stages.get(night);
}
const chapters=[opening(T,stage(true))];
const shots={};
for(const chapter of chapters){
  for(const [id,draw] of Object.entries(chapter.shots)){
    if(Object.hasOwn(shots,id))throw Error('Duplicate shot '+id);
    shots[id]=draw;
  }
}
const collect=key=>chapters.flatMap(c=>c[key]??[]);
film({VO:T.VO,CUT:T.CUT,CAP:T.CAP,DUR:T.done(),shots,ev:collect('ev'),texts:collect('texts'),stop:collect('stop')});
