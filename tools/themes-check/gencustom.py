import sys, re, tinycss2, collections
def split_sel(t):
    out=[];depth=0;q=None;cur=''
    for ch in t:
        if q:
            cur+=ch
            if ch==q: q=None
            continue
        if ch in '"\'': q=ch
        elif ch in '([': depth+=1
        elif ch in ')]': depth-=1
        elif ch==',' and depth==0:
            out.append(cur.strip()); cur=''; continue
        cur+=ch
    if cur.strip(): out.append(cur.strip())
    return out
norm_sel=lambda x: re.sub(r'\s*([>+~])\s*',r'\1',re.sub(r'\s+',' ',x.strip()))
def nval(v): return re.sub(r'\s+',' ',re.sub(r'#([0-9a-fA-F])\1([0-9a-fA-F])\2([0-9a-fA-F])\3\b',r'#\1\2\3',v)).strip().lower().replace(', ',',')
def spec(sel):
    s=re.sub(r'::?(not|is|where)\(','(',sel)  # count inner of :not as normal
    s=re.sub(r'\[[^\]]*\]',' .a ',s)
    s=re.sub(r'::[a-z-]+',' E ',s)
    s=re.sub(r':(before|after|first-line|first-letter)\b',' E ',s)
    s=re.sub(r':[a-z-]+(\([^)]*\))?',' .p ',s)
    a=len(re.findall(r'#[\w-]+',s)); s=re.sub(r'#[\w-]+',' ',s)
    b=len(re.findall(r'\.[\w-]+',s)); s=re.sub(r'\.[\w-]+',' ',s)
    c=len(re.findall(r'(?<![\w-])[a-zA-Z][\w-]*|\bE\b',s))
    return (a,b,c)
FAM=('border','background','margin','padding','font','outline','list-style','transition','-webkit-transition','text-decoration','overflow','flex','grid','columns','animation','-webkit-animation','inset')
def fam(p):
    if p=='line-height': return 'font'
    for f in FAM:
        if p==f or p.startswith(f+'-'): return f
    return p
def walk(path):
    out=[]; pos=[0]
    def w(nodes,media):
        for r in nodes:
            if r.type=='qualified-rule':
                pos[0]+=1
                sels=split_sel(tinycss2.serialize(r.prelude))
                ds=[]
                for x in tinycss2.parse_declaration_list(r.content, skip_whitespace=True, skip_comments=True):
                    if x.type!='declaration': continue
                    raw=tinycss2.serialize(x.value).strip()
                    ds.append((x.lower_name, nval(raw), raw, x.important))
                out.append(dict(pos=pos[0],media=media,sels=sels,decls=ds))
            elif r.type=='at-rule' and r.lower_at_keyword=='media' and r.content:
                w(tinycss2.parse_rule_list(r.content,skip_whitespace=True,skip_comments=True), tinycss2.serialize(r.prelude).strip())
    w(tinycss2.parse_stylesheet(open(path).read(),skip_whitespace=True,skip_comments=True),'')
    return out
cur_path, orig_path, out_path = sys.argv[1:4]
reset_path = sys.argv[4] if len(sys.argv)>4 else None
cur=walk(cur_path); orig=walk(orig_path)
oidx={}
for r in orig:
    m=re.sub(r'\s+','',r['media']).lower()
    for s in r['sels']:
        d=oidx.setdefault((m,norm_sel(s)),{})
        for p,nv,raw,imp in r['decls']: d[p]=(nv,imp)
# entries: (pos, media, sel, prop, nv, raw, imp)
entries=[]
for r in cur:
    m=re.sub(r'\s+','',r['media']).lower()
    for s in r['sels']:
        last={}
        for p,nv,raw,imp in r['decls']: last[p]=(nv,raw,imp)
        for p,(nv,raw,imp) in last.items():
            entries.append(dict(pos=r['pos'],media=r['media'],mkey=m,sel=s,prop=p,nv=nv,raw=raw,imp=imp,spec=spec(s)))
inC=set()
for i,e in enumerate(entries):
    o=oidx.get((e['mkey'],norm_sel(e['sel'])),{}).get(e['prop'])
    if o is None or o!=(e['nv'],e['imp']): inC.add(i)
# closure
byfam=collections.defaultdict(list)
for i,e in enumerate(entries): byfam[(fam(e['prop']),e['imp'],e['spec'])].append(i)
changed=True; added=0
while changed:
    changed=False
    for i in list(inC):
        e=entries[i]
        for j in byfam[(fam(e['prop']),e['imp'],e['spec'])]:
            if j not in inC and entries[j]['pos']>e['pos']:
                inC.add(j); changed=True; added+=1
# emit in order
rules=collections.OrderedDict()
for i in sorted(inC, key=lambda i:(entries[i]['pos'],i)):
    e=entries[i]
    rules.setdefault((e['pos'],e['media']),collections.OrderedDict()).setdefault(e['sel'],collections.OrderedDict())[e['prop']]=e['raw']+(' !important' if e['imp'] else '')
outl=[]
for (pos,media),sels in rules.items():
    groups=collections.OrderedDict()
    for s,d in sels.items(): groups.setdefault(tuple(d.items()),[]).append(re.sub(r'\s+',' ',s))
    body=''.join(',\n'.join(ss)+' {\n'+''.join(f'\t{p}: {v};\n' for p,v in items)+'}\n' for items,ss in groups.items())
    if media: body='@media '+re.sub(r'\s+',' ',media)+' {\n'+''.join('\t'+l for l in body.splitlines(True))+'}\n'
    outl.append(body)
head=open(reset_path).read()+'\n' if reset_path else ''
open(out_path,'w').write(head+'\n'.join(outl))
print('entries',len(entries),'custom decls',len(inC),'added by closure',added,'rules',len(outl))
