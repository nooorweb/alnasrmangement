const { execFile }=require('node:child_process');
const path=require('node:path');
const assert=require('node:assert/strict');
const worker=()=>new Promise((resolve,reject)=>execFile('C:/php84/php.exe',[path.join(__dirname,'payment-worker.php')],{windowsHide:true},(error,stdout)=>error?reject(error):resolve(JSON.parse(stdout))));
Promise.all([worker(),worker()]).then(results=>{
  assert.equal(results.filter(row=>row.status==='paid').length,1);
  assert.equal(results.filter(row=>row.status==='rejected').length,1);
  console.log('PASS: simultaneous MySQL payment attempts accepted one payment and rejected the overpayment.');
}).catch(error=>{console.error(error);process.exitCode=1;});
