@font-face{font-family:Janna;src:url('/newWeb/fonts/alfont_com_Janna-LT-Regular.ttf');font-display:swap}
@font-face{font-family:Janna;src:url('/newWeb/fonts/alfont_com_Janna-LT-Bold.ttf');font-weight:700;font-display:swap}
*{box-sizing:border-box}
[hidden]{display:none!important}
body{margin:0;font:17px/1.85 Janna,Tahoma,sans-serif;color:#173151;background:#f6f9fc;overflow-wrap:anywhere}
.wrap{width:min(1120px,91%);margin:auto}
.bar,.actions,nav div,a,button,.flag,summary,.fields{display:flex;align-items:center;gap:12px}
.bar{justify-content:space-between;flex-wrap:wrap}
a,button{color:#006790;font:inherit;font-weight:bold;text-decoration:none;gap:7px;cursor:pointer}
button{background:none;border:none;padding:6px 0}
a:hover,button:hover{text-decoration:underline}
svg{width:19px;height:19px;stroke:currentColor;stroke-width:1.7;fill:none;flex:none}
:focus-visible{outline:3px solid #dc8624;outline-offset:3px}
header{background:radial-gradient(ellipse at 93% 132%,#007c96,transparent 62%),linear-gradient(115deg,#071d3f,#103a65);color:white}
header>.bar{height:90px;border-bottom:1px solid #ffffff30;font:600 15px system-ui}
header b,summary b,h2 small{color:#007253;background:#dbf8ef;border-radius:6px;font:700 13px/1.6 system-ui;padding:2px 8px}
header>.bar b{margin-left:6px}
.hero{display:grid;grid-template-columns:1fr 46%;align-items:center;gap:5%;padding:58px 0 66px}
.flag{font-size:15px;color:#c0fbee}
.flag:before{content:"";width:8px;height:8px;background:#6af2d0;border-radius:100%;box-shadow:0 0 0 5px #65efe220}
h1,h2,h3,p{margin:0}
h1{font-size:clamp(32px,4vw,48px);line-height:1.45;margin:10px 0}
.hero p{color:#e1f2ff;max-width:490px}
.actions{flex-wrap:wrap;margin-top:25px}
.actions a{color:white;border:1px solid #ffffff65;padding:9px 18px;border-radius:10px;font-size:16px}
.actions .primary{background:#75f2d1;color:#083951;border-color:transparent}
.terminal,pre{background:#071e36;color:#edf7ff;border-radius:14px;padding:22px}
.terminal{border:1px solid #ffffff38;box-shadow:0 18px 32px #02142230;min-width:0}
.terminal button,.terminal span{color:#89f6da;font-size:15px}
.terminal small{color:#bdcfdf}
code,pre,.request{direction:ltr;unicode-bidi:isolate;text-align:left;font:15px/1.85 Consolas,monospace}
code{display:inline-block;max-width:100%;color:#135b80;background:#edf5fa;padding:0 5px;border-radius:5px}
.terminal code{display:block;background:none;color:#fff;padding:6px 0 16px;border-bottom:1px solid #ffffff25;border-radius:0}
.request{margin-top:18px}
pre{white-space:pre-wrap;max-height:380px;overflow:auto}
.terminal pre{padding:0;margin:12px 0;color:#b8d1ea}
nav{position:sticky;top:0;background:#fff;border-bottom:1px solid #dce6ed;z-index:1}
nav div.wrap{gap:32px;overflow:auto;white-space:nowrap;padding:3px}
nav a{padding:13px 0;color:#284563;font-size:16px;border-bottom:3px solid transparent}
nav a:hover{color:#016c94;border-color:currentColor;text-decoration:none}
main.wrap,footer.wrap{max-width:1000px}
section{scroll-margin-top:80px;padding:44px 0;border-bottom:1px solid #d8e3ea}
h2{font-size:28px;line-height:1.6}
h2 small{vertical-align:middle}
h3{font-size:19px;margin:18px 0 4px}
p,li,dd{color:#405a72}
p{margin-top:12px}
.steps{list-style:none;padding:0;counter-reset:step;display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.steps li,details,dl,input{border-radius:12px;background:#fff;border:1px solid #dbe6ef}
.steps li{padding:20px;font-size:16px}
.steps strong,aside strong{display:block;font-size:18px;color:#103754;margin-bottom:6px}
.steps li:before{counter-increment:step;content:counter(step,decimal-leading-zero);font:700 15px monospace;color:#00758a;display:block;margin-bottom:14px}
input{display:block;width:100%;padding:12px 16px;color:inherit;font:inherit;margin-top:20px}
summary{cursor:pointer;padding:15px 20px;list-style:none}
summary::-webkit-details-marker{display:none}
summary:after{content:"+";font:22px system-ui;color:#007397}
details{margin-top:9px;overflow:hidden}
details[open]{border-color:#92bcca}
details[open] summary:after{content:"−"}
summary:hover,details[open] summary{background:#eef8fc}
summary code{background:none}
summary strong{margin-left:auto}
.inside{padding:4px 22px 24px}
.inside button{margin-top:10px}
.link{display:block;padding:10px}
.fields{flex-wrap:wrap;gap:7px}
dl{display:grid;grid-template-columns:minmax(85px,auto) 1fr;overflow:hidden;margin:12px 0}
dt,dd{padding:10px 16px;border-bottom:1px solid #edf2f5;margin:0}
dt{background:#f1f7fb;font-weight:bold;direction:ltr;text-align:left}
ol{padding-right:22px}
li{margin-bottom:6px}
li::marker{font-weight:bold;color:#027986}
aside{background:#fff6e2;border-right:4px solid #dea034;padding:16px 22px;margin-top:24px;border-radius:8px}
footer{padding:26px 0;font-size:15px}
@media(max-width:920px){
    .hero,.steps{grid-template-columns:1fr;gap:16px}
    .hero{padding:30px 0}
    .hero p{max-width:none}
    .steps li{margin:0}
    .steps li:before{float:right;margin:8px 0 0 10px}
}
@media(max-width:640px){
    body{font-size:16px}
    header>.bar{height:76px}
    header img{width:95px;height:auto}
    nav div.wrap{flex-wrap:wrap;gap:0 18px;justify-content:center}
    nav a{font-size:14px;padding:5px 0}
    section{scroll-margin-top:96px}
    h2{font-size:24px}
    section{padding:30px 0}
    .actions a{font-size:14px;padding:10px}
    .terminal,pre,.inside{padding:15px}
    code,pre,.request{font-size:13px}
    summary{display:grid;grid-template-columns:1fr auto;gap:2px;padding:12px}
    summary:after{grid-column:2;grid-row:1/3}
    summary code{padding:0}
    dl{display:block}
    dt,dd{padding:8px 12px}
}
