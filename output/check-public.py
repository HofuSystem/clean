import subprocess as sp, concurrent.futures as cf, xml.etree.ElementTree as ET,re
base='https://cleanstation.app/'
def get(u):
 assert u.startswith(base)
 return sp.check_output(['curl.exe','--max-time','30','--retry','1','-sS','--compressed','-w','\n%{http_code} %{http_version} %header{content-encoding}',u]).decode('utf8','replace').rsplit('\n',1)
def links(u):
 xml,status=get(u)
 print(status,u,flush=True)
 return [x.text for x in ET.fromstring(xml).findall('.//{*}loc')]
def check(u):
 html,status=get(u)
 print(status,u,flush=True)
 if u[len(base):] in ['en','ar','en/faq','ar/faq']:
  for tag in ['h1','footer','summary']:
   for s in re.findall('<'+tag+r'\b.*?>(.*?)</'+tag+'>',html,re.S):
    print(' '.join(re.sub('<[^>]+>',' ',s).split())[:600],flush=True)
  print(re.findall(r'<script[^>]* src="([^"]+)',html),flush=True)
urls=[u for m in links(base+'sitemap.xml') for u in links(m)]
with cf.ThreadPoolExecutor(4) as pool:
 list(pool.map(check,urls+[base+p for p in ['ar/blog','services/car-wash','locations/riyadh/car-wash','services/home-cleaning']]))
