/**
 * Keeps page-to-page links working across deploys (inlined in <head> by layout.tsx).
 *
 * Next.js moves between pages by fetching a small data file (/page/index.txt).
 * Two things broke that on playchirp.com and showed visitors raw text at
 * /practice/index.txt or /login/index.txt:
 *  1. SiteGround's server caches .txt files for 6 months, so browsers kept
 *     data files from older builds.
 *  2. Pages from different builds (partial uploads) can't load each other's
 *     data, and Next then opens the data file itself as a page.
 * This script asks the server to re-check .txt data files (cheap 304 when
 * unchanged) and, when a data file comes from a different build, does a normal
 * full page load of the real page instead.
 */
export const RSC_GUARD = `(function(){
var F=window.fetch;if(!F||F.__chirp)return;var B=null;
function build(){if(B)return B;try{var q=self.__next_f||[];for(var i=0;i<q.length;i++){var s=q[i]&&q[i][1];if(typeof s==="string"){var m=s.match(/"b":"([^"]+)"/);if(m){B=m[1];break}}}}catch(e){}return B}
function g(input,init){var u;try{u=new URL(typeof input==="string"?input:(input&&(input.href||input.url))||"",location.href)}catch(e){return F.apply(this,arguments)}
if(u.origin!==location.origin||!/\\/index\\.txt$/.test(u.pathname))return F.apply(this,arguments);
var o=Object.assign({},init||{});o.cache="no-cache";
return F.call(this,input,o).then(function(r){var ct=r.headers.get("content-type")||"";if(!r.ok||ct.indexOf("text/plain")!==0)return r;var mine=build();if(!mine)return r;
return r.clone().text().then(function(t){var m=t.slice(0,4000).match(/"b":"([^"]+)"/);if(!m||m[1]===mine)return r;
var page=new URL(u.href);page.pathname=page.pathname.replace(/index\\.txt$/,"");page.searchParams.delete("_rsc");
var x=new Response("",{status:409,headers:{"content-type":"text/html"}});try{Object.defineProperty(x,"url",{value:page.href})}catch(e){}return x},function(){return r})})}
g.__chirp=1;window.fetch=g})();`;
