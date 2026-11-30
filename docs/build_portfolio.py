"""Build the five-page A3 submission body and the group rehearsal guide."""
from pathlib import Path
from xml.sax.saxutils import escape
import json
import build_project2 as b
from reportlab.pdfgen import canvas
from reportlab.lib import colors
from reportlab.lib.pagesizes import A3, A4, landscape
from reportlab.platypus import Paragraph, Table, TableStyle
from reportlab.lib.styles import ParagraphStyle

HERE=Path(__file__).resolve().parent
SIZE=landscape(A3)
W,H=SIZE
M=34
STYLE=ParagraphStyle('portfolio',fontName='Tahoma',fontSize=12,leading=13.8,textColor=colors.black)

def para(c,value,x,y,w,bold=False):
    p=Paragraph(('<b>'+b.rich(value)+'</b>') if bold else b.rich(value),STYLE)
    _,h=p.wrap(w,3000)
    if y-h<44: raise RuntimeError(f'Overflow: {value[:45]}')
    p.drawOn(c,x,y-h)
    return y-h-7

def title(c,number,sections):
    c.bookmarkPage(f'p{number}')
    c.addOutlineEntry(sections,f'p{number}',0)
    para(c,sections,M,H-28,W-2*M,True)
    c.setStrokeColor(b.LINE);c.line(M,H-53,W-M,H-53)
    c.setFont('Tahoma',12);c.setFillColor(colors.black)
    c.drawString(M,20,'Salone Studio - DCOMP207 - Project 2 portfolio')
    c.drawRightString(W-M,20,str(number))
    c.line(M,36,W-M,36)

def table(c,headers,rows,x,y,widths):
    data=[[Paragraph('<b>'+escape(v)+'</b>',STYLE) for v in headers]]
    data += [[Paragraph(b.rich(str(v)),STYLE) for v in row] for row in rows]
    t=Table(data,colWidths=widths)
    t.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),b.PALE),('GRID',(0,0),(-1,-1),.4,b.LINE),('VALIGN',(0,0),(-1,-1),'TOP'),('LEFTPADDING',(0,0),(-1,-1),7),('RIGHTPADDING',(0,0),(-1,-1),7),('TOPPADDING',(0,0),(-1,-1),5),('BOTTOMPADDING',(0,0),(-1,-1),5)]))
    _,h=t.wrap(sum(widths),2000)
    if y-h<44: raise RuntimeError('Table overflow')
    t.drawOn(c,x,y-h)
    return y-h-10

def shot(c,key,label,caption,x,y,w,h,region=None):
    para(c,label,x,y,w,True)
    used=b.draw_shot(c,key,x,y-23,w,h-58,region)
    para(c,caption,x,y-30-used,w)

def svg(c,name,x,y,w,h):
    region=({'x':720,'y':220,'width':500,'height':480} if name=='studio-scene.svg'
            else {'x':65,'y':45,'width':285,'height':100})
    b.draw_shot(c,'home',x,y+h,w,h,region)

def wire(c,kind,x,y,w,h):
    c.setStrokeColor(b.GRAY);c.setFillColor(colors.white);c.rect(x,y,w,h,fill=1)
    def box(label,xx,yy,ww,hh,fill=colors.white):
        c.setFillColor(fill);c.rect(xx,yy,ww,hh,fill=1)
        para(c,label,xx+6,yy+hh-6,ww-12)
    if kind=='desktop':
        box('Logo and navigation',x+8,y+h-42,w-16,32,b.PALE)
        box('Workspace\nmenu',x+8,y+8,84,h-58)
        box('Next lesson / progress',x+101,y+h-94,w-109,37)
        box('Learning path',x+101,y+55,w-109,36)
        box('Recent activity',x+101,y+12,w-109,36)
    elif kind=='mobile':
        box('Logo',x+6,y+h-34,w-12,27,b.PALE)
        box('Menu',x+6,y+h-68,w-12,27)
        box('Next lesson',x+6,y+h-110,w-12,40)
        box('Progress',x+6,y+46,w-12,31)
        box('Activity',x+6,y+10,w-12,31)
    else:
        box('Account form',x+6,y+h-40,w-12,32,b.PALE)
        for i,label in enumerate(['Name / email','Password','Field error','Submit']):
            box(label,x+6,y+h-80-i*34,w-12,29,b.PALE if label=='Submit' else colors.white)

def arch(c,x,y,w):
    gap=28;bw=(w-gap*3)/4
    for i,(head,body) in enumerate([
        ('Browser','HTML links and forms\nMember or administrator'),
        ('Apache / PHP','Session and form checks\nFeature rules and rendering'),
        ('PDO','Prepared SQL parameters\nTransactions and row locks'),
        ('TiDB Cloud','MySQL-compatible records\nShared web_sessions table')]):
        xx=x+i*(bw+gap)
        c.setFillColor(b.PALE if i==1 else b.GREEN if i==3 else colors.white)
        c.setStrokeColor(b.LINE);c.roundRect(xx,y,bw,72,5,fill=1)
        para(c,head,xx+10,y+62,bw-20,True);para(c,body,xx+10,y+42,bw-20)
        if i<3:b.arrow(c,[(xx+bw,y+36),(xx+bw+gap,y+36)],b.GRAY)

def erd(c,x,y,w):
    entries=[
      ('users','PK id; UNIQUE email','name, hash, goal'),
      ('member_profiles','PK/FK user_id (users)','bio, interest, role flags'),
      ('member_photos','PK/FK user_id (users)','mime, image bytes'),
      ('events','PK id; capacity, start','type, title, archived'),
      ('event_registrations','PK event_id + user_id','FK events + users; status'),
      ('progress','PK user_id + lesson_id','FK users; completed_at'),
      ('activity','PK id; FK user_id','description, created_at'),
      ('resources','PK id; UNIQUE starter_key','topic, title, URL'),
      ('discussions','PK id; FK author_id','FK users; title, body'),
      ('discussion_replies','PK id; FK discussion_id','FK author_id (users)'),
      ('mentorships','PK id; learner + mentor','2 FKs to users; status'),
      ('attempts','PK bucket','failures, started_at'),
      ('web_sessions','PK session id','payload, expires_at')]
    gap=12;bw=(w-gap*4)/5;bh=60
    for i,(name,a,z) in enumerate(entries):
        xx=x+(i%5)*(bw+gap);yy=y-(i//5)*(bh+10)
        c.setStrokeColor(b.LINE);c.setFillColor(colors.white);c.rect(xx,yy,bw,bh,fill=1)
        c.setFillColor(b.PALE if name=='users' else b.GREEN if name.startswith('event') else b.BLUE)
        c.rect(xx,yy+40,bw,20,fill=1,stroke=0)
        para(c,name,xx+5,yy+56,bw-10,True)
        para(c,a+'\n'+z,xx+5,yy+36,bw-10)
    # Representative parent-to-child links; every FK is identified in the boxes.
    for col,row in [(0,0),(3,0),(3,1)]:
        xx=x+col*(bw+gap);yy=y-row*(bh+10)
        b.arrow(c,[(xx+bw,yy+30),(xx+bw+gap,yy+30)],b.GRAY)
    b.arrow(c,[(x+bw/2,y),(x+bw/2,y-10)],b.GRAY)
    para(c,'Cardinality: user 1:N progress, activity, registrations, posts and replies. User 1:0..1 profile/photo.\nEvent 1:N registrations. Discussion 1:N replies. Mentorship links one learner and one mentor.',x+3*(bw+gap),y-90,2*bw+gap)

def portfolio():
    path=HERE/'Project 2 A3 Portfolio.pdf'
    c=canvas.Canvas(str(path),pagesize=SIZE)
    c.setTitle('Salone Studio - Project 2 A3 Portfolio - submission body')
    c.setAuthor('Salone Studio project group')
    title(c,1,'1 Organisation / 2 Problem and research')
    left=548;rightx=620;rightw=W-M-rightx
    y=H-72
    y=para(c,'Organisation and background',M,y,left,True)
    y=para(c,'We developed Salone Studio as a student learning and community platform inspired by Django Girls Freetown. Its October 2017 beginner workshop provides the local organisational context (Django Girls, 2017). Our platform is an independent coursework prototype, with no official affiliation.',M,y,left)
    y=para(c,'Mission and target users',M,y-3,left,True)
    y=para(c,'Our mission is to make early web development easier to follow and support. Beginner learners, particularly women interested in technology, use lessons and community help. Approved mentors support learners, while administrators manage records and participation.',M,y,left)
    y=para(c,'Services and continuation of Assignment 1',M,y-3,left,True)
    y=para(c,'We retained registration, login, logout, four lessons and saved learning progress. Project 2 adds profiles and pictures, workshops and bookings, resources, discussions, mentorship and administration with reporting.',M,y,left)
    y=para(c,'Problem analysis and research method',M,y-4,left,True)
    y=para(c,'We reviewed the supplied brief, assessment rubric and existing application, then traced the learner, mentor and administrator journeys. The original portal lacked the group-management workflows required by the final project (Limkokwing University of Creative Technology, 2026). This document and source review established our design requirements.',M,y,left)
    y=table(c,['User need','Our system response'],[
      ('Continue learning','A personal dashboard selects the next unfinished lesson and keeps progress between visits.'),
      ('Join a session','Workshop reservations, capacity checks and My participation connect bookings to attendance.'),
      ('Get help','Searchable resources, discussions and consent-based mentorship support further learning.'),
      ('Manage the community','Role-protected controls manage members, content, moderation and engagement reports.')],M,y,[145,left-145])
    para(c,'Scope and evaluation',M,y,left,True)
    para(c,'The prototype supports classroom demonstration and further learner evaluation. Our screenshots use sample records. Target-user usability research and a formal accessibility assessment remain future evaluation work.',M,y-22,left)
    shot(c,'home','Figure 1. Homepage and organisational identity','The original logo and illustration establish the public identity. Logo source: Django Girls (n.d.).',rightx,H-72,rightw,350,{'x':48,'y':35,'width':1168,'height':740})
    yy=H-440
    yy=para(c,'Group roster',rightx,yy,rightw,True)
    yy=table(c,['Member','Student ID'],b.ROSTER,rightx,yy,[rightw*.64,rightw*.36])
    yy=para(c,'Contents',rightx,yy-3,rightw,True)
    for label,page in [('Organisation and problem / research',1),('UI/UX and account interface references',2),('Member interfaces and participation',3),('Resources, community and administration',4),('System, final product and references',5)]:
        before=yy;yy=para(c,label+'  -  '+str(page),rightx,yy,rightw)
        c.linkRect('',f'p{page}',(rightx,yy,rightx+rightw,before),relative=0)
    c.showPage()
    title(c,2,'3 UI/UX / 4 Interface design: public account access')
    y=H-72
    para(c,'Mood board - implementation references',M,y,640,True)
    para(c,'We retained the Assignment 1 visual direction: local learning imagery, warm surfaces, clear type and familiar form controls. The mood board documents these references and their use in the implemented interface.',M,y-22,640)
    svg(c,'studio-scene.svg',M,460,240,210)
    svg(c,'django-girls.svg',300,600,300,65)
    para(c,'Local illustration and official logo\n(Django Girls, n.d.)',300,587,340)
    for i,(colour,name,hexcode) in enumerate([
        ('#fff8ef','Cream','#FFF8EF'),('#19172b','Navy','#19172B'),('#b63c10','Action','#B63C10'),('#ff763b','Accent','#FF763B'),('#326852','Feedback','#326852')]):
        xx=M+i*126;c.setFillColor(colors.HexColor(colour));c.setStrokeColor(b.LINE);c.rect(xx,430,111,28,fill=1)
        para(c,name+'\n'+hexcode,xx,420,120)
    para(c,'Typography and design system',M,365,640,True)
    para(c,'Interface: Segoe UI with Tahoma fallback. Bold headings establish hierarchy. Rounded white surfaces group related content. Orange identifies the main action; green supports success feedback. Labels, text and status messages carry meaning alongside colour.',M,343,640)
    para(c,'Wireframes reconstructed from the implemented pages',M,277,640,True)
    wire(c,'desktop',M,60,335,192)
    wire(c,'mobile',386,60,132,192)
    wire(c,'form',536,60,140,192)
    shot(c,'signup','Figure 2. Registration','Name, goal and password confirmation.',720,H-72,230,425)
    shot(c,'login','Figure 3. Login','Returning member account access.',970,H-72,185,310)
    para(c,'Interaction and responsive rules',720,330,435,True)
    para(c,'Field labels stay visible. Invalid input receives an inline error and valid text remains available for correction. Successful forms redirect and show confirmation. Visible keyboard focus supports navigation.',720,308,435)
    para(c,'On narrow screens, columns stack and workspace navigation becomes compact. Actions do not depend on hover. Reduced-motion styles disable non-essential transitions.',720,225,435)
    para(c,'The diagrams are reconstructed layout documentation. Figures 1-10 are real screenshots from the demonstration installation.',720,154,435)
    c.showPage()
    title(c,3,'4 Interface design: learning, profiles and events')
    shot(c,'dashboard','Figure 4. Personal dashboard','One completed lesson out of four gives 25% progress. Saved records choose the next lesson and learning goal.',M,H-72,718,405,b.crop_rect('dashboard',620))
    shot(c,'profile','Figure 5. Member profile','Members edit their details and upload a supported JPEG, PNG or WebP profile picture.',790,H-72,365,650,{'x':272,'y':174,'width':505,'height':807})
    shot(c,'events','Figure 6. Events and workshops','The sample record shows a saved reservation. My participation separates booking status from later attendance.',M,338,718,245,{'x':272,'y':355,'width':944,'height':210})
    para(c,'Main member workflow',M,88,718,True)
    para(c,'Register and sign in; follow a lesson; update the profile; reserve a workshop; review the saved participation record.',M,66,718)
    c.showPage()
    title(c,4,'4 Interface design: resources, community and administration')
    shot(c,'resources','Figure 7. Resource library','Text and topic filters narrow the active guides. Interests influence the recommended resource.',M,H-72,547,348,b.crop_rect('resources',440))
    shot(c,'admin','Figure 9. Administrator panel','Role checks protect member/content management, moderation, attendance, engagement totals and CSV export.',615,H-72,539,446,b.crop_rect('admin',640))
    shot(c,'community','Figure 8. Community discussion','Members start threads and replies, find other members and reach the mentorship area.',M,380,547,291,b.crop_rect('community',526))
    para(c,'Figure 10. Mentorship',615,285,539,True)
    b.draw_shot(c,'mentorship',615,260,539,156,{'x':272,'y':632,'width':944,'height':280})
    para(c,'This accepted demonstration connection shows the final state. Both participants agree to email sharing before contact details appear.',615,95,539)
    c.showPage()
    title(c,5,'5 System / 6 Final product / References')
    arch(c,M,680,W-2*M)
    para(c,'Architecture. Apache/PHP render pages; PDO binds SQL parameters following the PHP manual (PHP Documentation Group, n.d.).',M,670,W-2*M)
    para(c,'Code: public/ contains pages and assets; app/ contains sessions, validation and feature rules; config/ supplies environment settings.\ndatabase/ holds SQL definitions; bin/ holds setup commands; tests/ contains verification scripts.',M,641,W-2*M)
    para(c,'Database / ERD. PK identifies a row; FK links a parent. The two mentorship user references have distinct learner and mentor roles.',M,600,W-2*M,True)
    erd(c,M,520,W-2*M)
    para(c,'Navigation and main workflows',M,362,650,True)
    para(c,'Home opens signup/login. The workspace links lessons, events, resources, community and profile. Administrators receive an additional protected menu. A booking checks the form token, locks the event row, checks capacity, saves the reservation and redirects.',M,340,650)
    para(c,'Verification: 29 November 2026',M,276,650,True)
    para(c,'50 local HTTP checks passed. Eight session checks passed locally and eight passed against TiDB over TLS. The hosted application passed 32 workflow checks. These are distinct test scopes, not a count of unique tests.',M,254,650)
    para(c,'Final product',760,362,395,True)
    b.draw_qr(c,b.LIVE,760,250,88);b.draw_qr(c,b.REPO,994,250,88)
    para(c,'Live system',760,248,185);para(c,'Source repository',994,248,165)
    for url,yy in [(b.LIVE,224),(b.REPO,204)]:
        c.setFillColor(colors.black);c.setFont('Tahoma',12);c.drawString(760,yy,url)
        c.linkURL(url,(760,yy-3,1156,yy+14),relative=0)
    yy=187
    yy=para(c,'References',M,yy,W-2*M,True)
    refs=[
      ('Django Girls (2017) Freetown workshop. Available at: https://djangogirls.org/de/freetown1/ (Accessed: 30 November 2026).','https://djangogirls.org/de/freetown1/'),
      ('Django Girls (n.d.) Resources. Logo source. Available at: https://github.com/DjangoGirls/resources (Accessed: 30 November 2026).','https://github.com/DjangoGirls/resources'),
      ('Limkokwing University of Creative Technology (2026) DCOMP207 Final Project brief and assessment rubric. Faculty of Information and Communication Technology, Sierra Leone. Supplied course documents.',''),
      ('PHP Documentation Group (n.d.) PHP manual: password hashing and PDO prepared statements. Available at: https://www.php.net/manual/en/ (Accessed: 30 November 2026).','https://www.php.net/manual/en/')]
    for label,url in refs:
        before=yy;yy=para(c,label,M,yy,W-2*M)
        if url:c.linkURL(url,(M,yy,W-M,before),relative=0)
    c.showPage();c.save();print(path)

if __name__=='__main__':
    portfolio()
