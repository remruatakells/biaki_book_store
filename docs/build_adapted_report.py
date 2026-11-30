from html.parser import HTMLParser
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
from xml.sax.saxutils import escape
import re, textwrap
import struct

ROOT = Path(__file__).resolve().parent
HTML = ROOT / 'Biaki_Book_Store_Project_Documentation.html'
DOCX = ROOT / 'Biaki_Book_Store_Project_Documentation.docx'
PDF = ROOT / 'Biaki_Book_Store_Project_Documentation.pdf'
TEMPLATE = Path('/Users/remruata/Downloads/Online_Book_Store_Project_Documentation_Finale.docx')

class Blocks(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.items=[]; self.cover=False; self.active=None; self.table=None; self.row=None; self.cell=None
    def handle_starttag(self, tag, attrs):
        a=dict(attrs)
        if tag=='section' and 'cover' in a.get('class',''): self.cover=True
        if tag=='div' and 'pagebreak' in a.get('class',''):
            self.items.append({'tag':'pagebreak','text':'','cover':self.cover}); return
        if tag=='table': self.table=[]
        if tag=='img': self.items.append({'tag':'image','src':a.get('src',''),'alt':a.get('alt',''),'cover':self.cover})
        if tag=='tr': self.row=[]
        if tag in ('th','td'): self.cell=[]
        if tag in ('h1','h2','h3','p','li'):
            self.active={'tag':tag,'text':'','cover':self.cover,'class':a.get('class','')}
    def handle_data(self, data):
        if self.active is not None: self.active['text']+=data
        elif self.cell is not None: self.cell.append(data)
    def handle_endtag(self, tag):
        if tag in ('h1','h2','h3','p','li') and self.active is not None:
            self.active['text']=' '.join(self.active['text'].split())
            if self.active['text']: self.items.append(self.active)
            self.active=None
        elif tag in ('th','td') and self.cell is not None:
            self.row.append(' '.join(' '.join(self.cell).split())); self.cell=None
        elif tag=='tr' and self.row is not None:
            if self.table is not None: self.table.append(self.row)
            self.row=None
        elif tag=='table' and self.table is not None:
            self.items.append({'tag':'table','rows':self.table,'cover':self.cover}); self.table=None
        elif tag=='section' and self.cover:
            self.cover=False; self.items.append({'tag':'pagebreak','text':'','cover':False})

parser=Blocks(); parser.feed(HTML.read_text(encoding='utf-8')); blocks=parser.items

# Build an editable Word document using standard Office Open XML.
W='http://schemas.openxmlformats.org/wordprocessingml/2006/main'
R='http://schemas.openxmlformats.org/officeDocument/2006/relationships'
PKG='http://schemas.openxmlformats.org/package/2006/relationships'
CT='http://schemas.openxmlformats.org/package/2006/content-types'
def x(tag, attrs=None, children=()):
    attr=''.join(f' {k}="{escape(str(v), {chr(34): "&quot;"})}"' for k,v in (attrs or {}).items())
    return f'<{tag}{attr}>'+''.join(children)+f'</{tag}>'
def wx(tag): return f'w:{tag}'
def run(text, bold=False, italic=False, size=None, color=None):
    props=[]
    if bold: props.append('<w:b/>')
    if italic: props.append('<w:i/>')
    if size: props.append(f'<w:sz w:val="{size}"/><w:szCs w:val="{size}"/>')
    if color: props.append(f'<w:color w:val="{color}"/>')
    rp=f'<w:rPr>{"".join(props)}</w:rPr>' if props else ''
    return f'<w:r>{rp}<w:t xml:space="preserve">{escape(text)}</w:t></w:r>'
def paragraph(text, style=None, align=None, pagebreak=False, bold=False, size=None, color=None, before=None, after=None, keepnext=False):
    pp=[]
    if style: pp.append(f'<w:pStyle w:val="{style}"/>')
    if align: pp.append(f'<w:jc w:val="{align}"/>')
    if keepnext: pp.append('<w:keepNext/>')
    if before is not None or after is not None:
        pp.append(f'<w:spacing w:before="{before or 0}" w:after="{after if after is not None else 100}"/>')
    ppr=f'<w:pPr>{"".join(pp)}</w:pPr>' if pp else ''
    content=f'<w:r><w:br w:type="page"/></w:r>' if pagebreak else run(text,bold,size=size,color=color)
    return f'<w:p>{ppr}{content}</w:p>'
def table_xml(rows):
    if not rows: return ''
    n=max(len(r) for r in rows); width=9026//max(1,n); grid=''.join(f'<w:gridCol w:w="{width}"/>' for _ in range(n))
    borders='<w:tblBorders><w:top w:val="single" w:sz="5" w:color="9EACBA"/><w:left w:val="single" w:sz="5" w:color="9EACBA"/><w:bottom w:val="single" w:sz="5" w:color="9EACBA"/><w:right w:val="single" w:sz="5" w:color="9EACBA"/><w:insideH w:val="single" w:sz="4" w:color="B8C3CE"/><w:insideV w:val="single" w:sz="4" w:color="B8C3CE"/></w:tblBorders>'
    trxml=[]
    for ri,row in enumerate(rows):
        cells=[]
        for ci in range(n):
            val=row[ci] if ci<len(row) else ''
            shade='<w:shd w:fill="E7EEF5"/>' if ri==0 else ''
            text=escape(val)
            cells.append(f'<w:tc><w:tcPr><w:tcW w:w="{width}" w:type="dxa"/>{shade}</w:tcPr><w:p><w:pPr><w:spacing w:after="40"/></w:pPr>{run(text,bold=(ri==0),size=18)}</w:p></w:tc>')
        trxml.append('<w:tr>'+''.join(cells)+'</w:tr>')
    return f'<w:tbl><w:tblPr><w:tblW w:w="9026" w:type="dxa"/><w:tblLayout w:type="fixed"/>{borders}</w:tblPr><w:tblGrid>{grid}</w:tblGrid>{"".join(trxml)}</w:tbl>'

image_blocks=[b for b in blocks if b['tag']=='image']
image_ids={b['src']:f'rId{4+i}' for i,b in enumerate(image_blocks)}
image_files={src:(ROOT/src).read_bytes() for src in image_ids}
def image_xml(src, alt, image_id):
    data=image_files[src]
    width_px,height_px=struct.unpack('>II',data[16:24])
    cx=5_303_520
    cy=int(cx*height_px/width_px)
    name=Path(src).name
    return f'''<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0"><wp:extent cx="{cx}" cy="{cy}"/><wp:docPr id="{image_id}" name="{escape(alt)}" descr="{escape(alt)}"/><wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect="1"/></wp:cNvGraphicFramePr><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic><pic:nvPicPr><pic:cNvPr id="{image_id}" name="{escape(name)}" descr="{escape(alt)}"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="{image_ids[src]}"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="{cx}" cy="{cy}"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>'''

body=[]
last_break=False
for b in blocks:
    tag=b['tag']; text=b.get('text','')
    if tag=='pagebreak':
        if not last_break: body.append(paragraph('',pagebreak=True))
        last_break=True
        continue
    if tag=='image':
        body.append(image_xml(b['src'],b['alt'],10+len([x for x in blocks[:blocks.index(b)] if x['tag']=='image'])))
        last_break=False
        continue
    if tag=='table': body.append(table_xml(b['rows'])); last_break=False; continue
    if tag=='h1':
        if b.get('cover'):
            size=30 if text.startswith('NATIONAL INSTITUTE') else 52 if text=='Biaki Book Store' else 30
            body.append(paragraph(text,align='center',bold=True,size=size,after=220))
        else:
            if b.get('class')=='chapter' and not last_break: body.append(paragraph('',pagebreak=True))
            body.append(paragraph(text,style='Heading1'))
        last_break=False
    elif tag=='h2':
        if b.get('cover'): body.append(paragraph(text,align='center',bold=True,size=32,after=220))
        else: body.append(paragraph(text,style='Heading2'))
        last_break=False
    elif tag=='h3':
        if b.get('cover'): body.append(paragraph(text,align='center',size=28,after=300))
        else:
            if text.startswith('3.4.'):
                body.append(paragraph('',pagebreak=True))
            body.append(paragraph(text,style='Heading3',keepnext=text.startswith('Figure 3.') or text.startswith('3.4.')))
        last_break=False
    elif tag=='li': body.append(paragraph('•  '+text,style='ListParagraph')); last_break=False
    elif tag=='p':
        if b.get('cover'):
            body.append(paragraph(text,align='center',size=24,after=150))
        else: body.append(paragraph(text))
        last_break=False

# Add a compact header and page-number footer.
sect='<w:sectPr><w:footerReference w:type="default" r:id="rId3"/><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:left="1440" w:right="1440" w:gutter="0" w:header="0" w:top="1134" w:footer="0" w:bottom="1134"/><w:pgBorders w:display="allPages" w:offsetFrom="page"><w:top w:val="single" w:sz="6" w:space="24" w:color="000000"/><w:left w:val="single" w:sz="6" w:space="24" w:color="000000"/><w:bottom w:val="single" w:sz="6" w:space="24" w:color="000000"/><w:right w:val="single" w:sz="6" w:space="24" w:color="000000"/></w:pgBorders><w:pgNumType w:fmt="decimal"/><w:docGrid w:type="default" w:linePitch="100" w:charSpace="0"/></w:sectPr>'
document=f'''<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="{W}" xmlns:r="{R}" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><w:body>{''.join(body)}{sect}</w:body></w:document>'''
with ZipFile(TEMPLATE) as template_zip:
    styles=template_zip.read('word/styles.xml')
    template_assets={name:template_zip.read(name) for name in ['word/numbering.xml','word/fontTable.xml','word/settings.xml','word/theme/theme1.xml']}
footer=f'''<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:ftr xmlns:w="{W}"><w:p><w:pPr><w:jc w:val="center"/></w:pPr>{run('NIELIT Aizawl Centre  |  Page ',size=18)}<w:r><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:instrText xml:space="preserve"> PAGE </w:instrText></w:r><w:r><w:fldChar w:fldCharType="end"/></w:r></w:p></w:ftr>'''
content_types=f'''<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="{CT}"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/><Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/><Override PartName="/word/numbering.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"/><Override PartName="/word/fontTable.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.fontTable+xml"/><Override PartName="/word/settings.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/><Override PartName="/word/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/><Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/></Types>'''
image_rels=''.join(f'<Relationship Id="{image_ids[src]}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/{Path(src).name}"/>' for src in image_ids)
rels=f'''<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="{PKG}"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>{image_rels}</Relationships>'''
rootrels=f'''<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="{PKG}"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/></Relationships>'''
core='''<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>Biaki Book Store Project Documentation</dc:title><dc:subject>BCA Minor Project Report</dc:subject><dc:creator>Lalbiakhlui</dc:creator></cp:coreProperties>'''
with ZipFile(DOCX,'w',ZIP_DEFLATED) as z:
    z.writestr('[Content_Types].xml',content_types)
    z.writestr('_rels/.rels',rootrels)
    z.writestr('word/document.xml',document)
    z.writestr('word/styles.xml',styles)
    z.writestr('word/footer1.xml',footer)
    z.writestr('word/_rels/document.xml.rels',rels)
    z.writestr('docProps/core.xml',core)
    for path,data in template_assets.items(): z.writestr(path,data)
    for src,data in image_files.items(): z.writestr(f'word/media/{Path(src).name}',data)

# Create a portable A4 PDF in the supplied report's classic style.
WPT,HPT=595,842; pages=[]; NAVY=(0,0,0); INK=(0,0,0); MUTED=(.25,.25,.25)
def esc_pdf(s): return s.encode('cp1252','replace').decode('cp1252').replace('\\','\\\\').replace('(','\\(').replace(')','\\)')
def tcmd(x,y,s,size=10,font='F1',color=INK):
    r,g,b=color; return f'{r:.3f} {g:.3f} {b:.3f} rg BT /{font} {size} Tf {x:.1f} {y:.1f} Td ({esc_pdf(s)}) Tj ET'
def lcmd(x1,y1,x2,y2,color=(.8,.84,.88),width=.6):
    r,g,b=color; return f'{r:.3f} {g:.3f} {b:.3f} RG {width} w {x1} {y1} m {x2} {y2} l S'
def rcmd(x,y,w,h,color):
    r,g,b=color; return f'{r:.3f} {g:.3f} {b:.3f} rg {x} {y} {w} {h} re f'
# Cover page
cover=[b for b in blocks if b.get('cover') and b['tag'] not in ('pagebreak','table')]
cc=[lcmd(25,25,WPT-25,25,(0,0,0),.6),lcmd(25,HPT-25,WPT-25,HPT-25,(0,0,0),.6),lcmd(25,25,25,HPT-25,(0,0,0),.6),lcmd(WPT-25,25,WPT-25,HPT-25,(0,0,0),.6)]
y=790
for b in cover:
    s=b.get('text','')
    if not s: continue
    if b['tag']=='h1' and s.startswith('NATIONAL INSTITUTE'):
        cc.append(tcmd(48,y,s,13,'F2',INK)); y-=23
    elif b['tag']=='p' and ('Deemed to be University' in s or 'NIELIT Aizawl' in s):
        cc.append(tcmd(48,y,s,11,'F1',INK)); y-=18
    elif b['tag']=='h1' and s=='Biaki Book Store':
        y=560; cc.append(tcmd(54,y,s,25,'F2',INK)); y-=34
    elif b['tag']=='h1':
        cc.append(tcmd(54,y,s,16,'F2',INK)); y-=24
    elif b['tag']=='h2':
        cc.append(tcmd(54,y,s,14,'F2',INK)); y-=24
    elif b['tag']=='h3':
        cc.append(tcmd(54,y,s,12,'F1',INK)); y-=32
    else:
        for ln in textwrap.wrap(s,78): cc.append(tcmd(54,y,ln,11,'F1',INK)); y-=16
        y-=5
cc.append(lcmd(54,130,WPT-54,130,(.4,.4,.4),.6)); cc.append(tcmd(54,105,'BCA Minor Project Report  |  Session 2024-2027',10,'F1',MUTED)); pages.append(cc)
cur=[]; py=780
def newpage():
    global cur,py
    if len(cur)>4: pages.append(cur)
    cur=[lcmd(25,25,WPT-25,25,(0,0,0),.6),lcmd(25,HPT-25,WPT-25,HPT-25,(0,0,0),.6),lcmd(25,25,25,HPT-25,(0,0,0),.6),lcmd(WPT-25,25,WPT-25,HPT-25,(0,0,0),.6)]; py=780
def room(n):
    global py
    if py-n<65: newpage()
def addlines(ls,size=11,font='F1',lead=16,x=56,color=INK,after=7):
    global py
    room(len(ls)*lead+after)
    for ln in ls: cur.append(tcmd(x,py,ln,size,font,color)); py-=lead
    py-=after
def pdf_para(s,indent=0):
    addlines(textwrap.wrap(s,88-indent,break_long_words=False,break_on_hyphens=False) or [''],size=11,lead=16,x=56+indent,after=8)
def pdf_table(rows):
    global py
    if not rows: return
    n=max(len(row) for row in rows)
    weights={2:[0.32,0.68],3:[0.25,0.25,0.50]}.get(n,[1/n]*n)
    widths=[483*w for w in weights]
    def draw_row(row,header=False):
        global py
        font=8.2 if not header else 8.5; lead=10.2
        cells=[row[i] if i<len(row) else '' for i in range(n)]
        wrapped=[textwrap.wrap(str(cell),max(9,int((widths[i]-10)/(font*.50))),break_long_words=True,break_on_hyphens=False) or [''] for i,cell in enumerate(cells)]
        height=max(20,max(len(lines) for lines in wrapped)*lead+8)
        if py-height<65:
            newpage()
            if not header and rows:
                draw_row(rows[0],True)
        top=py; bottom=py-height; x0=56
        fill=(0.84,0.90,0.97) if header else (0.97,0.985,1.0)
        cur.append(rcmd(x0,bottom,sum(widths),height,fill))
        cur.append(lcmd(x0,top,x0+sum(widths),top,(.55,.62,.70),.45))
        cur.append(lcmd(x0,bottom,x0+sum(widths),bottom,(.55,.62,.70),.45))
        xx=x0
        for i,width in enumerate(widths):
            cur.append(lcmd(xx,top,xx,bottom,(.55,.62,.70),.45))
            for j,line in enumerate(wrapped[i]):
                cur.append(tcmd(xx+5,top-12-j*lead,line,font,'F2' if header else 'F1',INK))
            xx+=width
        cur.append(lcmd(xx,top,xx,bottom,(.55,.62,.70),.45))
        py=bottom-3
    for ri,row in enumerate(rows): draw_row(row,ri==0)
    py-=5
newpage()
for b in blocks:
    tag=b['tag']; s=b.get('text','')
    if b.get('cover'): continue
    if tag=='pagebreak':
        if cur and len(cur)>3: newpage()
        continue
    if tag=='h1':
        if b.get('class')=='chapter': newpage()
        room(60); py-=11; hx=max(54,(WPT-len(s)*8)/2); addlines([s],16,'F2',20,hx,INK,7); cur.append(lcmd(54,py+2,WPT-54,py+2,(.4,.4,.4),.5)); py-=6
    elif tag=='h2':
        room(50); py-=6; addlines([s],13.5,'F2',19,54,INK,6)
    elif tag=='h3':
        if s in ('Figure 3.3 Seller and Admin Review Flow','Figure 3.4 Entity Relationship Diagram'): newpage()
        if s.startswith('3.4.'): newpage()
        room(45); py-=3; addlines([s],12,'F2',17,56,INK,5)
    elif tag=='p': pdf_para(s)
    elif tag=='image':
        png=(ROOT/b['src']).read_bytes()
        iw,ih=struct.unpack('>II',png[16:24])
        scale=min(417/iw,580/ih)
        dw,dh=iw*scale,ih*scale
        room(dh+20)
        x=(WPT-dw)/2; y=py-dh
        cur.append(f'q {dw:.2f} 0 0 {dh:.2f} {x:.2f} {y:.2f} cm /Im{list(image_ids).index(b["src"])+1} Do Q')
        py=y-18
    elif tag=='li':
        ls=textwrap.wrap(s,84,break_long_words=False,break_on_hyphens=False) or ['']; addlines(['- '+ls[0]]+['  '+a for a in ls[1:]],10.5,'F1',15,60,INK,4)
    elif tag=='table':
        pdf_table(b.get('rows',[]))
if cur: pages.append(cur)
# Assemble a minimal valid PDF with Helvetica fonts.
objs=[b'',b'']
def pobj(v):
    if isinstance(v,str): v=v.encode('latin-1')
    objs.append(v); return len(objs)
f1=pobj('<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman >>'); f2=pobj('<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold >>'); pids=[]
pdf_image_ids={}
for i,src in enumerate(image_ids,1):
    png=(ROOT/src).read_bytes(); iw,ih=struct.unpack('>II',png[16:24])
    jpeg=(ROOT/src.replace('.png','.jpg')).read_bytes()
    pdf_image_ids[f'Im{i}']=pobj(f'<< /Type /XObject /Subtype /Image /Width {iw} /Height {ih} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length {len(jpeg)} >>\nstream\n'.encode()+jpeg+b'\nendstream')
for n,cmds in enumerate(pages,1):
    cmds=list(cmds)
    if n>1: cmds.append(tcmd(WPT/2-30,39,f'Page {n-1} of {len(pages)-1}',9,'F1',MUTED))
    stream='\n'.join(cmds).encode('cp1252','replace'); cid=pobj(b'<< /Length '+str(len(stream)).encode()+b' >>\nstream\n'+stream+b'\nendstream')
    xobjects=' '.join(f'/{name} {oid} 0 R' for name,oid in pdf_image_ids.items())
    pids.append(pobj(f'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {WPT} {HPT}] /Resources << /Font << /F1 {f1} 0 R /F2 {f2} 0 R >> /XObject << {xobjects} >> >> /Contents {cid} 0 R >>'))
objs[0]=b'<< /Type /Catalog /Pages 2 0 R >>'; objs[1]=('<< /Type /Pages /Kids ['+' '.join(f'{p} 0 R' for p in pids)+f'] /Count {len(pids)} >>').encode()
pdf=bytearray(b'%PDF-1.4\n%\xe2\xe3\xcf\xd3\n'); offs=[0]
for i,o in enumerate(objs,1): offs.append(len(pdf)); pdf.extend(f'{i} 0 obj\n'.encode()); pdf.extend(o); pdf.extend(b'\nendobj\n')
xref=len(pdf); pdf.extend(f'xref\n0 {len(objs)+1}\n'.encode()); pdf.extend(b'0000000000 65535 f \n')
for o in offs[1:]: pdf.extend(f'{o:010d} 00000 n \n'.encode())
pdf.extend(f'trailer\n<< /Size {len(objs)+1} /Root 1 0 R >>\nstartxref\n{xref}\n%%EOF\n'.encode()); PDF.write_bytes(pdf)
print(f'Created {DOCX.name} and {PDF.name} ({len(pages)} PDF pages)')
