from pathlib import Path
from xml.sax.saxutils import escape
import argparse
import json
import math
import re

from PIL import Image
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.lib import colors
from reportlab.lib.pagesizes import A4, A3, landscape
from reportlab.lib.styles import ParagraphStyle
from reportlab.pdfgen import canvas
from reportlab.platypus import Paragraph, Table, TableStyle
from reportlab.graphics.barcode import qr
from reportlab.graphics.shapes import Drawing
from reportlab.graphics import renderPDF

HERE = Path(__file__).resolve().parent
SHOTS = HERE / 'screenshots' / 'project2'
REGIONS = json.loads((SHOTS / 'regions.json').read_text(encoding='utf-8'))
parser = argparse.ArgumentParser()
parser.add_argument('--live-url', default='https://salone-studio.vercel.app/')
parser.add_argument('--repository', default='https://github.com/codelyA23/salone-studio')
args = parser.parse_args()
LIVE = args.live_url
REPO = args.repository
for name, file in [('Tahoma', 'tahoma.ttf'), ('Tahoma-Bold', 'tahomabd.ttf')]:
    pdfmetrics.registerFont(TTFont(name, str(Path('C:/Windows/Fonts') / file)))
pdfmetrics.registerFontFamily('Tahoma', normal='Tahoma', bold='Tahoma-Bold', italic='Tahoma', boldItalic='Tahoma-Bold')
INK = colors.HexColor('#19172b')
GRAY = colors.HexColor('#5d5a62')
LINE = colors.HexColor('#d9d9d9')
ORANGE = colors.HexColor('#b63c10')
PALE = colors.HexColor('#fff0e3')
PAPER = colors.HexColor('#fff8ef')
BLUE = colors.HexColor('#e8effb')
GREEN = colors.HexColor('#e5f1e9')
BLACK = colors.black
STYLES = {
    'body': ParagraphStyle('body', fontName='Tahoma', fontSize=12, leading=13.8, spaceAfter=6, textColor=INK),
    'small': ParagraphStyle('small', fontName='Tahoma', fontSize=10, leading=11.5, textColor=INK),
    'caption': ParagraphStyle('caption', fontName='Tahoma', fontSize=10, leading=11.5, textColor=GRAY),
    'reportcaption': ParagraphStyle('reportcaption', fontName='Tahoma', fontSize=12, leading=13.8, textColor=GRAY),
    'board': ParagraphStyle('board', fontName='Tahoma', fontSize=12, leading=14, textColor=INK),
    'label': ParagraphStyle('label', fontName='Tahoma-Bold', fontSize=14, leading=17, textColor=BLACK),
    'head': ParagraphStyle('head', fontName='Tahoma-Bold', fontSize=16, leading=19, textColor=BLACK),
}
ROSTER = [
    ('Mohamed Sow', '905004376'),
    ('Emmanuel Samura', '905004388'),
    ('Abdulsallam A koroma', '905006488'),
    ('Alie Timothy Kallon', '9005005621'),
    ('Marion M Sillah', '905004728'),
]

def rich(text):
    bits = re.split(r'(\*\*[^*]+\*\*)', text)
    return ''.join('<b>'+escape(s[2:-2])+'</b>' if s.startswith('**') else escape(s) for s in bits).replace('\n','<br/>')

def text(c, content, x, y, width, style='body'):
    paragraph = Paragraph(rich(content), STYLES[style])
    _, height = paragraph.wrap(width, 5000)
    paragraph.drawOn(c, x, y-height)
    return y-height-6

def heading(c, title, x, y, width):
    return text(c, title, x, y-6, width, 'head') - 3

def grid(c, headers, rows, x, y, widths, size=10):
    sty = ParagraphStyle('table-cell', parent=STYLES['small'], fontSize=size, leading=size*1.15)
    data = [[Paragraph('<b>'+escape(v)+'</b>',sty) for v in headers]]
    data += [[Paragraph(rich(str(v)),sty) for v in row] for row in rows]
    table = Table(data,colWidths=widths,hAlign='LEFT')
    table.setStyle(TableStyle([
        ('BACKGROUND',(0,0),(-1,0),PALE),('GRID',(0,0),(-1,-1),.45,LINE),
        ('VALIGN',(0,0),(-1,-1),'MIDDLE'),('TOPPADDING',(0,0),(-1,-1),5),
        ('BOTTOMPADDING',(0,0),(-1,-1),5),('LEFTPADDING',(0,0),(-1,-1),7),
        ('RIGHTPADDING',(0,0),(-1,-1),7),
    ]))
    _, height=table.wrap(sum(widths),5000)
    table.drawOn(c,x,y-height)
    return y-height-8

def crop_rect(name, max_height=None):
    r = dict(REGIONS[name]['region'])
    if max_height:
        r['height']=min(r['height'],max_height)
    return r

def draw_shot(c,name,x,y,width,height,region=None):
    image=SHOTS/(name+'.jpg')
    with Image.open(image) as im:
        iw,ih=im.size
    r=region or crop_rect(name)
    # Clip the original screenshot in the PDF. The captured image stays unmodified.
    scale=min(width/r['width'],height/r['height'])
    dw,dh=r['width']*scale,r['height']*scale
    px=x+(width-dw)/2
    py=y-dh
    c.saveState()
    clip=c.beginPath()
    clip.rect(px,py,dw,dh)
    c.clipPath(clip,stroke=0)
    c.drawImage(str(image), px-r['x']*scale,
                py-(ih-r['y']-r['height'])*scale,
                width=iw*scale,height=ih*scale,mask='auto')
    c.restoreState()
    c.setStrokeColor(LINE)
    c.setLineWidth(.55)
    c.rect(px,py,dw,dh,stroke=1,fill=0)
    return dh

def draw_qr(c,url,x,y,size):
    code=qr.QrCodeWidget(url)
    bounds=code.getBounds()
    d=Drawing(size,size,transform=[size/(bounds[2]-bounds[0]),0,0,size/(bounds[3]-bounds[1]),0,0])
    d.add(code)
    renderPDF.draw(d,c,x,y)
    c.linkURL(url,(x,y,x+size,y+size),relative=0)

def arrow(c,points,color=GRAY,label=None):
    c.setStrokeColor(color)
    c.setLineWidth(1.15)
    path=c.beginPath()
    path.moveTo(*points[0])
    for xy in points[1:]:
        path.lineTo(*xy)
    c.drawPath(path)
    a,b=points[-2:]
    ang=math.atan2(b[1]-a[1],b[0]-a[0])
    for offset in [-.48,.48]:
        c.line(b[0],b[1],b[0]-6*math.cos(ang+offset),b[1]-6*math.sin(ang+offset))
    if label:
        c.setFont('Tahoma',9)
        c.setFillColor(GRAY)
        c.drawCentredString((a[0]+b[0])/2,(a[1]+b[1])/2+7,label)

def icon(c,kind,x,y,size=23):
    c.saveState()
    c.translate(x,y)
    s=size/24
    c.scale(s,s)
    c.setStrokeColor(INK)
    c.setFillColor(INK)
    c.setLineWidth(1.4)
    if kind=='database':
        c.ellipse(2,16,22,23,stroke=1,fill=0)
        c.line(2,19,2,4)
        c.line(22,19,22,4)
        c.arc(2,0,22,8,startAng=180,extent=180)
        c.arc(2,8,22,16,startAng=180,extent=180)
    elif kind=='browser':
        c.roundRect(1,3,22,18,2,stroke=1,fill=0)
        c.line(1,16,23,16)
        c.circle(5,18,0.6,stroke=0,fill=1)
        c.circle(8,18,0.6,stroke=0,fill=1)
    elif kind=='person':
        c.circle(12,18,4,stroke=1,fill=0)
        c.arc(3,0,21,16,startAng=0,extent=180)
        c.line(3,8,3,2)
        c.line(21,8,21,2)
    elif kind=='lock':
        c.roundRect(4,1,16,13,2,stroke=1,fill=0)
        c.arc(7,9,17,24,startAng=0,extent=180)
        c.line(7,16,7,13)
        c.line(17,16,17,13)
    elif kind=='code':
        for points in [[(8,18),(2,12),(8,6)],[(16,18),(22,12),(16,6)]]:
            arrow(c,points,INK)
        c.line(14,21,10,3)
    else:
        c.roundRect(2,2,20,20,2,stroke=1,fill=0)
        c.line(2,14,22,14)
        c.line(2,9,22,9)
        c.circle(18,18,.8,stroke=0,fill=1)
    c.restoreState()

def node(c,title,subtitle,x,y,w,h,fill=BLUE,kind='server',font=11):
    c.setFillColor(fill)
    c.setStrokeColor(LINE)
    c.roundRect(x,y,w,h,8,fill=1,stroke=1)
    icon(c,kind,x+10,y+h/2-12,24)
    c.setFillColor(INK)
    c.setFont('Tahoma-Bold',font)
    c.drawString(x+43,y+h/2+6,title)
    c.setFont('Tahoma',9)
    c.drawString(x+43,y+h/2-10,subtitle)

def architecture(c,x,y,width,height,deployment=False):
    # Coordinates scale as one vector drawing, preserving clear lines in print.
    c.saveState()
    c.translate(x,y)
    c.scale(width/1080,height/245)
    c.setFillColor(PAPER)
    c.setStrokeColor(LINE)
    c.roundRect(0,0,1080,245,10,fill=1,stroke=1)
    node(c,'Members and mentors','Browser and HTML forms',20,145,230,70,BLUE,'browser',13)
    node(c,'Apache and PHP','Sessions and feature rules',335,145,300,70,PALE,'server',13)
    node(c,'MySQL data store','Accounts and participation',760,145,300,70,GREEN,'database',13)
    arrow(c,[(250,180),(335,180)],ORANGE,'HTTP')
    arrow(c,[(635,180),(760,180)],ORANGE,'PDO / SQL')
    node(c,'Local assets','CSS, logo and illustrations',20,35,230,65,BLUE,'code',12)
    node(c,'Access checks','Login, ownership and admin',335,35,300,65,PALE,'lock',12)
    node(c,'Shared session records','Expiry and session rotation',760,35,300,65,GREEN,'lock',12)
    arrow(c,[(485,145),(485,100)],GRAY)
    arrow(c,[(485,35),(485,18),(910,18),(910,35)],GRAY)
    arrow(c,[(335,145),(290,120),(250,70)],GRAY)
    c.setFillColor(GRAY)
    c.setFont('Tahoma',10)
    c.drawString(20,119,'Pages return rendered HTML and use redirects after successful form submissions.')
    c.restoreState()

def footer(c,page,kind,size):
    w,h=size
    c.setStrokeColor(LINE)
    c.line(40,36,w-40,36)
    c.setFillColor(GRAY)
    c.setFont('Tahoma',12 if kind=='Report' else 11)
    c.drawString(40,21,'Salone Studio | DCOMP207 | '+kind)
    c.drawRightString(w-40,21,str(page))

def report():
    path=HERE/'Project 2 Report.pdf'
    c=canvas.Canvas(str(path),pagesize=A4)
    c.setTitle('Salone Studio Project 2 Report')
    c.setAuthor('Salone Studio project group')
    w,h=A4
    x=46
    width=w-92
    def start(page,title):
        c.bookmarkPage('r'+str(page))
        c.addOutlineEntry(title,'r'+str(page),level=0)
        c.setFont('Tahoma-Bold',22)
        c.setFillColor(BLACK)
        c.drawString(x,h-48,title)
        footer(c,page,'Report',A4)
        return h-66
    def end(y):
        if y<49:
            raise RuntimeError('Report page overflows by '+str(49-y))
        c.showPage()

    y=start(1,'Salone Studio Project 2 Report')
    y=text(c,'Full Organisation and Community Management Platform\nBSEM Semester 5 | Web Programming | 2026',x,y,width)
    y=grid(c,['Group member','Student ID'],ROSTER,x,y,[width*.65,width*.35],12)
    y=heading(c,'Contents',x,y,width)
    for label,page in [('Organisation and purpose',1),('Problem research and design',2),('System and implementation',3),('Interface and evaluation',4),('Final product and references',5)]:
        c.setFont('Tahoma',12)
        c.setFillColor(INK)
        c.drawString(x,y-12,label)
        c.drawRightString(w-x,y-12,str(page))
        c.linkRect('', 'r'+str(page),(x,y-15,w-x,y+1),relative=0)
        y-=19
    y=heading(c,'Organisation and purpose',x,y,width)
    y=text(c,'We developed Salone Studio as a learning and community platform inspired by Django Girls Freetown. The official Freetown page describes a beginner programming workshop held in October 2017 and its aim of bringing more women into technology (Django Girls, 2017). Our project applies that learning focus to a PHP community portal.',x,y,width)
    y=text(c,'Assignment 1 provided registration, login, logout and a personal dashboard. For Project 2, we extended that foundation with member profiles, workshop bookings, a searchable resource library, discussions, mentorship and administration.',x,y,width)
    y=text(c,'Our mission is to make early web development easier to follow and support. Our target users are beginner learners, particularly women interested in technology, together with mentors and administrators. The main services are guided lessons, participation tracking, shared learning resources and community support.',x,y,width)
    y=text(c,'The accompanying A3 display sheets provide the larger interface figures and diagrams referenced throughout this report.',x,y,width)
    end(y)

    y=start(2,'Problem research and design')
    y=heading(c,'Problem and user needs',x,y,width)
    y=text(c,'The brief asks us to develop the existing platform into a complete organisation or community management system (Limkokwing University of Creative Technology, 2026). We identified needs by reviewing that brief, the original application and the journeys required for learning, workshop participation and administration.',x,y,width)
    y=text(c,'A learner needs an account, a clear next lesson, saved progress and a way to find relevant help. A mentor needs to see requests and decide whether to connect. An administrator needs reliable member records, event attendance, content management and participation summaries. Our analysis informed the design requirements.',x,y,width)
    y=grid(c,['Need','Response in our system'],[
        ('Continue learning','A dashboard selects the next unfinished lesson and displays saved progress.'),
        ('Join a workshop','A member reserves a place and tracks its status in My participation.'),
        ('Find guidance','Searchable resources, discussion replies and mentor requests support further learning.'),
        ('Manage the community','Role-protected admin screens manage users, events, resources, moderation and reports.'),
    ],x,y,[width*.29,width*.71],12)
    y=heading(c,'UI and UX decisions',x,y,width)
    y=text(c,'We retained the recognisable logo and warm visual direction from Assignment 1. The design palette uses cream surfaces, navy text, orange actions and green feedback. The interface uses Segoe UI with Tahoma fallbacks, visible focus states, labelled forms and consistent spacing. The design board combines the actual interface references, colour swatches and a reconstructed layout wireframe.',x,y,width)
    y=text(c,'The public pages guide a visitor towards registration and login. After login, the workspace menu gives access to lessons, events, resources, community and profile. Administrators receive an additional menu item. Forms retain valid text after errors and display a clear success message after saving.',x,y,width)
    y=text(c,'Display sheet 1 shows entry and account access. Sheets 2 and 3 show the member and administrator journeys. Sheet 4 connects those screens to the architecture and database.',x,y,width)
    end(y)

    y=start(3,'System and implementation')
    architecture(c,x,y-132,width,125)
    y-=147
    y=text(c,'Figure 1. Browser requests pass through Apache and PHP to the database. The larger version appears on display sheet 4.',x,y,width,'reportcaption')
    y=heading(c,'Application structure',x,y,width)
    y=text(c,'We use PHP to render HTML and handle form submissions. The public folder contains the pages and local assets. Shared code in app handles sessions, database access, validation, views, lessons, event rules and admin actions. The config folder holds environment-aware settings, and database contains the SQL definitions.',x,y,width)
    y=text(c,'MySQL stores accounts, progress, activity, profiles, image bytes, events, registrations, resources, threads, replies and mentorships. Foreign keys connect records to their owners. Composite keys prevent duplicate progress and bookings. A separate session table supports a hosted application with multiple running instances.',x,y,width)
    y=heading(c,'Access and data integrity',x,y,width)
    y=text(c,'We hash passwords using password_hash and verify them during login. The PHP manual describes this function as creating a strong one-way password hash (PHP Documentation Group, n.d.a). Login rotates the session identifier, and idle sessions expire after 30 minutes. Admin checks run before data is read or changed.',x,y,width)
    y=text(c,'Prepared statements bind user values to SQL parameters (PHP Documentation Group, n.d.b). We escape displayed user text, validate uploads and check a session token before state-changing forms. Profile changes use the session owner. Mentorship contact details become visible after acceptance and agreement from both participants.',x,y,width)
    y=text(c,'Workshop registration runs in a transaction that locks the event row before counting occupied places. This keeps two simultaneous requests from taking the last place. Attendance is recorded after the workshop starts. The ERD, navigation map and workflow diagrams are on display sheet 4.',x,y,width)
    end(y)

    y=start(4,'Interface and evaluation')
    y=text(c,'Our interface evidence covers all nine views named in the brief. The screenshots use demonstration accounts and sample events so that the workflows can be followed from a saved record to its displayed result.',x,y,width)
    y=grid(c,['Feature and figure','Implemented behaviour'],[
        ('Homepage, signup and login\nFigures 2-4 | sheet 1','Public introduction, validated registration and session-based login.'),
        ('Dashboard and profile\nFigures 5-6 | sheet 2','Saved lesson progress, a next lesson, learning goals, editable profile and image upload.'),
        ('Events\nFigure 7 | sheet 2','Upcoming sessions, reserved places, cancellation and attendance history.'),
        ('Resources\nFigure 8 | sheet 3','Topic and text filters over the active learning library.'),
        ('Community\nFigure 9 | sheet 3','Discussion threads and replies, member profiles and mentorship connections.'),
        ('Admin panel\nFigure 10 | sheet 3','Member and content management, event attendance, engagement totals and CSV export.'),
    ],x,y,[width*.37,width*.63],12)
    y=heading(c,'Verification results',x,y,width)
    y=text(c,'On 29 November 2026, the isolated Apache and MariaDB test installation passed all 50 existing HTTP checks with database-backed sessions enabled. These checked registration, password verification, protected pages, session rotation, logout, lesson completion and private-folder access.',x,y,width)
    y=text(c,'Eight additional checks verified session storage across separate handlers, expiry and destruction. The screenshot session also confirmed the displayed lesson progress, resource recommendation, reserved event, discussion reply, mentorship contact view and admin report. The earlier group integration run tested booking conflicts, attendance, moderation and mentorship transitions.',x,y,width)
    if LIVE:
        y=text(c,'The Vercel deployment also passed 32 live workflow checks against TiDB Cloud, covering account access, lessons, profile changes, bookings, discussions, mentorship and CSV reporting. All eight session-storage checks passed on TiDB over TLS. The live test records were removed after verification.',x,y,width)
    y=heading(c,'Evaluation and limitations',x,y,width)
    y=text(c,'The platform brings account access, learning, participation and administration into one workflow. Our evidence comes from controlled checks and demonstration records. Further evaluation with target learners would be needed to assess navigation clarity, accessibility and the usefulness of the curriculum.' + ('' if LIVE else ' The portfolio deployment still requires database compatibility and live workflow checks.'),x,y,width)
    end(y)

    y=start(5,'Final product and references')
    if LIVE:
        y=text(c,'Live demonstration: '+LIVE,x,y,width)
        c.linkURL(LIVE,(x,y,w-x,y+18),relative=0)
    else:
        y=text(c,'Live demonstration: Vercel project configured; cloud database sign-in and live verification remain pending.',x,y,width)
    y=text(c,'Source repository: '+REPO,x,y,width)
    c.linkURL(REPO,(x,y,w-x,y+18),relative=0)
    draw_qr(c,REPO,x,y-76,76)
    y=text(c,'Repository QR code\nScan to view the source, SQL and installation instructions.',x+90,y-5,width-90)
    y-=61
    if LIVE:
        draw_qr(c,LIVE,x,y-65,65)
        y=text(c,'Live system QR code\nScan to open the deployed application.',x+90,y,width-90)-45
    y=heading(c,'Conclusion',x,y,width)
    y=text(c,'We continued the Assignment 1 platform into a broader learning and community management system. Members can follow lessons, join events and request support, while administrators manage participation and content. The A3 display presents the interface evidence and the relationships behind those workflows.',x,y,width)
    y=heading(c,'References',x,y,width)
    refs=[
        ('Django Girls (2017) Freetown workshop. Available at: https://djangogirls.org/de/freetown1/ (Accessed: 29 November 2026).','https://djangogirls.org/de/freetown1/'),
        ('Django Girls (n.d.) Resources. Logo source. Available at: https://github.com/DjangoGirls/resources (Accessed: 29 November 2026).','https://github.com/DjangoGirls/resources'),
        ('Limkokwing University of Creative Technology (2026) DCOMP207 Final Project brief and assessment rubric. Faculty of Information and Communication Technology, Sierra Leone. Supplied course documents.',''),
        ('PHP Documentation Group (n.d.a) password_hash. PHP manual. Available at: https://www.php.net/manual/en/function.password-hash.php (Accessed: 29 November 2026).','https://www.php.net/manual/en/function.password-hash.php'),
        ('PHP Documentation Group (n.d.b) Prepared statements and stored procedures. PHP manual. Available at: https://www.php.net/manual/en/pdo.prepared-statements.php (Accessed: 29 November 2026).','https://www.php.net/manual/en/pdo.prepared-statements.php'),
    ]
    for item,url in refs:
        before=y
        y=text(c,item,x,y,width)
        if url:
            c.linkURL(url,(x,y,w-x,before),relative=0)
    y=text(c,'Figures 1-14 and the screenshots are drawn from our project source and demonstration installation. The Django Girls logo remains attributed to its source.',x,y,width,'reportcaption')
    end(y)
    c.save()
    print(path)

def board_header(c,page,title,subtitle):
    w,h=landscape(A3)
    c.setFillColor(BLACK)
    c.setFont('Tahoma-Bold',26)
    c.drawString(34,h-44,title)
    text(c,subtitle,34,h-60,w-68,'board')
    footer(c,page,'Display',landscape(A3))

def figure(c,name,number,title,caption,x,y,width,height,region=None):
    text(c,'Figure '+str(number)+'  '+title,x,y,width,'label')
    dh=draw_shot(c,name,x,y-24,width,height-60,region)
    text(c,caption,x,y-30-dh,width,'board')

def wireframe(c,x,y,width,height):
    c.saveState()
    c.translate(x,y)
    c.setFillColor(PAPER)
    c.setStrokeColor(LINE)
    c.roundRect(0,0,width,height,6,fill=1,stroke=1)
    c.setFillColor(GRAY)
    c.setFont('Tahoma',10)
    c.drawString(10,height-18,'Reconstructed workspace wireframe')
    c.setFillColor(colors.white)
    c.rect(10,height-48,width-20,22,fill=1,stroke=1)
    c.setFillColor(INK)
    c.drawString(18,height-40,'Logo                    Workspace navigation')
    c.setFillColor(PALE)
    c.rect(10,12,70,height-70,fill=1,stroke=1)
    c.setFillColor(INK)
    c.drawString(17,height-75,'Menu')
    c.setFillColor(colors.white)
    c.rect(90,12,width-100,height-70,fill=1,stroke=1)
    c.setFillColor(INK)
    c.drawString(99,height-75,'Heading and next action')
    c.drawString(99,height-94,'Progress and saved records')
    c.restoreState()

def entity(c,name,fields,x,y,width,height,fill=BLUE):
    c.setFillColor(colors.white)
    c.setStrokeColor(LINE)
    c.roundRect(x,y,width,height,4,fill=1,stroke=1)
    c.setFillColor(fill)
    c.rect(x,y+height-23,width,23,fill=1,stroke=0)
    c.setFillColor(INK)
    c.setFont('Tahoma-Bold',10.5)
    c.drawString(x+7,y+height-15,name)
    c.setFont('Tahoma',9.2)
    for i,line in enumerate(fields):
        c.drawString(x+7,y+height-38-i*12,line)

def erd(c,x,y,width,height):
    c.saveState()
    c.translate(x,y)
    # Connectors run behind entity boxes. Each dependent table names its foreign key.
    bw=width/4-18
    bh=65
    gapx=(width-4*bw)/3
    gapy=13
    data=[
        ('users',['PK id','name, email UNIQUE','password_hash, goal']),
        ('member_profiles',['PK FK user_id -> users','bio, interest','admin, mentor, suspended']),
        ('events',['PK id','start, capacity, archived','title, type, location']),
        ('resources',['PK id','title, topic, URL','archived']),
        ('progress',['PK FK user_id -> users','PK lesson_id','completed_at']),
        ('member_photos',['PK FK user_id -> users','mime, image bytes']),
        ('event_registrations',['PK FK event_id -> events','PK FK user_id -> users','status, registered_at']),
        ('mentorships',['PK id; 2 user FKs','learner_id + mentor_id UNIQUE','message, status']),
        ('activity',['PK id; FK user_id -> users','description, created_at']),
        ('discussions',['PK id; author_id -> users','title, body, is_hidden']),
        ('discussion_replies',['PK id; discussion_id FK','author_id -> users','body, is_hidden']),
        ('attempts',['PK bucket','failures, started_at']),
        ('web_sessions',['PK session id','payload, expires_at']),
    ]
    coords=[]
    for i,(name,fields) in enumerate(data):
        col=i%4
        row=i//4
        px=col*(bw+gapx)
        py=height-(row+1)*bh-row*gapy
        coords.append((px,py))
    for source,target in [(0,4),(2,6)]:
        sx,sy=coords[source]
        tx,ty=coords[target]
        arrow(c,[(sx+bw/2,sy),(tx+bw/2,ty+bh)],colors.HexColor('#9aa7ba'))
    for source,target in [(0,1),(9,10)]:
        sx,sy=coords[source]
        tx,ty=coords[target]
        arrow(c,[(sx+bw,sy+bh/2),(tx,ty+bh/2)],colors.HexColor('#9aa7ba'))
    for i,(name,fields) in enumerate(data):
        px,py=coords[i]
        entity(c,name,fields,px,py,bw,bh,PALE if name=='users' else GREEN if name in ['events','event_registrations'] else BLUE)
    text(c,'User 1 to many progress, activity, registrations, threads and replies.\nUser 1 to optional profile and photo. Mentorship has learner and mentor user references.\nEvent 1 to many registrations. Thread 1 to many replies.',bw+gapx,82,width-bw-gapx,'small')
    c.restoreState()

def flowbox(c,title,steps,x,y,width):
    text(c,title,x,y,width,'label')
    yy=y-24
    for i,step in enumerate(steps):
        c.setFillColor(PAPER if i%2==0 else BLUE)
        c.setStrokeColor(LINE)
        c.roundRect(x,yy-26,width,26,4,fill=1,stroke=1)
        text(c,step,x+7,yy-6,width-14,'small')
        if i<len(steps)-1:
            arrow(c,[(x+width/2,yy-27),(x+width/2,yy-37)],ORANGE)
        yy-=39

def displays():
    path=HERE/'Project 2 A3 Display.pdf'
    c=canvas.Canvas(str(path),pagesize=landscape(A3))
    c.setTitle('Salone Studio Project 2 A3 Display')
    c.setAuthor('Salone Studio project group')
    w,h=landscape(A3)

    board_header(c,1,'Salone Studio','A community learning platform | Public entry and account access')
    for url,label,xx in ([(REPO,'Source code',w-214),(LIVE,'Live system',w-114)] if LIVE else [(REPO,'Source code',w-114)]):
        draw_qr(c,url,xx,h-82,70)
        c.setFont('Tahoma',10)
        c.setFillColor(INK)
        c.drawCentredString(xx+35,h-91,label)
    figure(c,'home',2,'Homepage','The public page introduces the learning journey and the community purpose.',34,h-104,665,390,
           {'x':20,'y':20,'width':1220,'height':750})
    figure(c,'signup',3,'Registration','Server-validated account details, a learning goal and password confirmation.',734,h-104,420,570)
    figure(c,'login',4,'Login','A returning member opens a personal workspace through a protected session.',34,333,315,270,
           {'x':690,'y':295,'width':470,'height':400})
    text(c,'Design references',382,333,318,'label')
    text(c,'Cream surfaces, navy headings, orange actions and green feedback. The logo and local illustration establish the visual reference.',382,308,318,'board')
    for i,(colour,label) in enumerate([(PAPER,'Cream'),(INK,'Navy'),(ORANGE,'Orange'),(GREEN,'Green')]):
        xx=384+i*77
        c.setFillColor(colour)
        c.setStrokeColor(LINE)
        c.roundRect(xx,228,58,29,4,fill=1,stroke=1)
        text(c,label,xx,219,68,'small')
    wireframe(c,382,80,318,115)
    text(c,'Design system',734,152,420,'label')
    text(c,'Segoe UI and Tahoma interface fonts. Repeated form fields, rounded buttons, visible labels, active navigation and inline status feedback.',734,128,420,'board')
    c.showPage()

    board_header(c,2,'Learning and participation','Saved progress, member identity and workshop registration')
    figure(c,'dashboard',5,'Member dashboard','The sample member has completed one of four lessons. The next lesson and learning goal come from saved records.',34,h-104,718,389,crop_rect('dashboard',620))
    figure(c,'profile',6,'Member profile','Members edit their name, goal, interest and bio. The form also accepts a supported profile picture.',790,h-104,365,651,
           {'x':272,'y':174,'width':505,'height':807})
    figure(c,'events',7,'Events and workshops','The selected workshop shows a saved reservation. My participation also keeps past attendance records.',34,330,718,236,
           {'x':272,'y':355,'width':944,'height':210})
    text(c,'Participation workflow',34,91,718,'label')
    text(c,'Browse upcoming sessions  >  Reserve a place  >  Track participation  >  Administrator records attendance',34,67,718,'board')
    c.showPage()

    board_header(c,3,'Community and administration','Learning resources, shared discussion and engagement reporting')
    figure(c,'resources',8,'Resource library','Search and topic filters narrow the active guide collection. Relevant topics are ordered by the member’s interest.',34,h-104,547,348,crop_rect('resources',440))
    figure(c,'admin',10,'Admin panel','Role-protected controls manage members, events, resources and moderation. Reports show saved participation and offer a CSV export.',615,h-104,539,446,crop_rect('admin',640))
    figure(c,'community',9,'Community discussion','A thread, reply count, member directory and mentorship form one community area.',34,365,547,291,crop_rect('community',526))
    text(c,'Mentorship',615,271,539,'label')
    draw_shot(c,'mentorship',615,246,539,156,{'x':272,'y':632,'width':944,'height':280})
    text(c,'An accepted demonstration connection. Contact details are shared after both members agree.',615,83,539,'board')
    c.showPage()

    board_header(c,4,'How the system connects','Architecture, data relationships, navigation and main workflows')
    text(c,'Figure 11  Application architecture',34,h-104,w-68,'label')
    architecture(c,34,h-330,w-68,190)
    text(c,('Deployment: Vercel Apache/PHP container and TiDB Cloud MySQL-compatible storage.' if LIVE else
            'Verified demonstration: local Apache/PHP and MariaDB. Deployment target: Vercel container and TiDB Cloud.'),34,h-342,w-68,'board')
    text(c,'Figure 12  Database relationships',34,456,742,'label')
    erd(c,34,102,742,332)
    text(c,'PK identifies a row. FK links to its parent. One user can own many records. Lesson IDs refer to the PHP curriculum.',34,88,742,'small')
    text(c,'Figure 13  Navigation',814,456,340,'label')
    text(c,'Home  >  Signup / Login\nWorkspace  >  Lessons / Events / Resources\nCommunity  >  Threads / Members / Mentorship\nProfile  >  Member view\nAdmin  >  Members / Content / Attendance / Reports',814,431,340,'board')
    flowbox(c,'Figure 14  Booking and access',[
        'Signed-in member + valid form token',
        'Lock event and check open places',
        'Save registration and activity',
        'Redirect to saved booking status'
    ],814,318,340)
    text(c,'Account access',814,131,340,'label')
    text(c,'Validate login  >  Rotate session  >  Check user and role on each protected request  >  Logout destroys the session',814,108,340,'board')
    c.showPage()
    c.save()
    print(path)

if __name__=='__main__':
    report()
    displays()
