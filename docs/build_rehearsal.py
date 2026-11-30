"""Current group overview, rehearsal instructions and planned responsibilities."""
from pathlib import Path
from reportlab.pdfgen import canvas
from reportlab.lib.pagesizes import A4
import build_project2 as b

HERE=Path(__file__).resolve().parent
W,H=A4;X=44;WIDTH=W-88
def start(c,n,title):
    c.bookmarkPage('g'+str(n));c.addOutlineEntry(title,'g'+str(n),0)
    c.setFont('Tahoma-Bold',18);c.setFillColor(b.BLACK);c.drawString(X,H-44,title)
    b.footer(c,n,'Report',A4)
    return H-64
def p(c,value,y):return b.text(c,value,X,y,WIDTH)
def h(c,value,y):return b.heading(c,value,X,y,WIDTH)
def end(c,y):
    if y<48:raise RuntimeError('Guide overflow')
    c.showPage()
def make():
    path=HERE/'Salone Studio System Overview.pdf'
    c=canvas.Canvas(str(path),pagesize=A4);c.setTitle('Salone Studio system overview and group rehearsal');c.setAuthor('Salone Studio project group')
    y=start(c,1,'System overview and presentation')
    y=p(c,'Salone Studio is our PHP learning and community platform. It continues Assignment 1 with profiles, workshop participation, resources, discussions, mentorship and an administrator workspace. Learners follow lessons and ask for help. Mentors respond to requests. Administrators manage content, attendance and reports.',y)
    y=h(c,'Proposed 15-minute speaking order',y)
    rows=[('00:00-04:15','Mohamed Sow\n905004376','Purpose, continuation, account access and dashboard. Slides 1-5.'),('04:15-05:30','Marion M Sillah\n905004728','Profile editing and resource search. Slide 6.'),('05:30-07:15','Abdulsallam A koroma\n905006488','Workshop reservation and participation. Slides 7-8.'),('07:15-09:30','Emmanuel Samura\n905004388','Discussion and mentorship. Slides 9-10.'),('09:30-12:30','Alie Timothy Kallon\n905004621','Administration, architecture and integrity. Slides 11-13.'),('12:30-15:00','Mohamed Sow\n905004376','Hosting, live demonstration and questions. Slides 14-16.')]
    y=b.grid(c,['Time','Presenter','Speaking responsibility'],rows,X,y,[90,155,WIDTH-245],12)
    y=p(c,'The brief allocates presentation marks but specifies no speaking duration. This is a rehearsal schedule. The appendix contains supporting Q&A, database relationships, the group roster and references.',y)
    y=p(c,'The speaking plan assigns preparation and demonstration topics. It is not a claim about who wrote particular application files.',y)
    end(c,y)
    y=start(c,2,'Demonstration preparation')
    y=h(c,'Accounts and sessions',y)
    y=p(c,'Use separate browser profiles or private windows for a learner and a mentor/administrator. Confirm the login for each role before projecting. The approved presentation administrator credentials are in the local private access file outside the public repository. Keep passwords out of the slides and screenshots.',y)
    y=h(c,'Prepare a coherent sample journey',y)
    y=p(c,'The labelled sample journey was prepared on 30 November 2026: one ordinary learner with saved progress and a profile interest; an upcoming reserved workshop; a separate started workshop with sample attendance; a discussion and reply; and a pending mentorship request. Seven preparation checks passed. The private learner access file is Project 2 - Private Rehearsal Access.txt outside the project repository.',y)
    y=p(c,'Before presenting, verify that these examples still have the intended state. Use a report window including the started workshop. Demonstrate the pending mentor decision once; prepare another request before repeating that transition. Each presenter must still rehearse their own actions.',y)
    y=h(c,'Presentation controls',y)
    y=p(c,'PowerPoint preparation is deferred. Use the five-page A3 portfolio as the visual walkthrough and follow the speaking order in this guide. Slide numbers describe the working presentation outline and can be adjusted when the deck is resumed.',y)
    y=h(c,'Offline fallback',y)
    y=p(c,'Keep the five-page A3 portfolio and the supplied screenshots available locally. If a network action fails, show its matching screenshot, state the saved result it illustrates and continue. These figures use sample data; do not describe them as real workshop attendance or user-research results.',y)
    y=p(c,'Live system: https://salone-studio.vercel.app/\nSource: https://github.com/codelyA23/salone-studio',y)
    end(c,y)
    y=start(c,3,'Assigned checks and handoffs')
    rows=[('Mohamed','Create or sign into a rehearsal account, complete a lesson, log out and revisit a protected page.','Progress persists; login rotates the session; protected pages redirect after logout.'),('Marion','Edit a profile and interest, try a supported picture and search or filter resources.','Saved fields reappear; invalid images fail; the topic/search results match.'),('Abdulsallam','Reserve and cancel a future workshop place, then inspect My participation.','The saved status updates and the place is released. Booking is distinct from attendance.'),('Emmanuel','Post a discussion/reply and trace a mentorship request through a mentor decision.','The reply persists. Pending contacts stay hidden; accepted contacts appear after agreement.'),('Timothy','Record attendance after the start time, inspect admin totals and download CSV. Test a regular member against admin.php.','The report reflects saved records; CSV uses its selected window; ordinary members receive 403.')]
    y=b.grid(c,['Presenter','Rehearsal action','Expected result'],rows,X,y,[82,218,WIDTH-300],12)
    y=h(c,'Handoff cues',y)
    y=p(c,'Mohamed: Marion will show the profile and resource library.\nMarion: Abdulsallam will show workshop participation.\nAbdulsallam: Emmanuel will show community support.\nEmmanuel: Timothy will show the administration and implementation.\nTimothy: Mohamed will close with hosting, verification and the complete journey.',y)
    end(c,y)
    y=start(c,4,'Responsibility and evidence plan')
    y=p(c,'This allocation divides the remaining group preparation and review work. Each person should retain evidence of the actions they actually complete. A speaking assignment alone does not establish a development contribution.',y)
    rows=[('Mohamed Sow','Application implementation and integration. Coordinate the final demo and package review.','Implementation completed. Demo/package sign-off remains to be recorded.'),('Alie Timothy Kallon','Review architecture and access controls; verify admin reporting and booking capacity.','Planned: keep tested URLs, expected/actual results and a dated screenshot or review note.'),('Emmanuel Samura','Verify discussion and mentorship; review the related documentation explanations.','Planned: keep the thread/reply and request-state evidence from rehearsal.'),('Abdulsallam A koroma','Check workshop registration, cancellation, participation and attendance explanations.','Planned: keep the booking/status evidence and test notes.'),('Marion M Sillah','Check profile fields, picture handling and resource search; review visible labels.','Planned: keep before/after profile and filtered-resource evidence.')]
    y=b.grid(c,['Member','Responsibility','Evidence / status'],rows,X,y,[106,212,WIDTH-318],12)
    y=h(c,'Completion record',y)
    y=p(c,'For each completed task, record: date; person; action or file reviewed; expected result; actual result; evidence location; and any follow-up. Change Planned to Completed only after the person performs the work. A blank record remains unconfirmed.',y)
    y=p(c,'The editable Group Responsibilities and Rehearsal.md file provides the same allocation and a completion log. Keep this working record separate from the five-page submission portfolio.',y)
    end(c,y)
    y=start(c,5,'Technical questions and final checks')
    for q,a in [
      ('How does the system remember a member?','The browser cookie identifies a session. PHP checks the session and current account. The hosted deployment stores session payloads in web_sessions; account, progress and community records persist separately.'),
      ('Can a member open the admin panel?','The admin route checks the current role. A signed-in account without administrator access receives 403.'),
      ('What protects the last workshop place?','A transaction locks the event row before counting active registrations and saving a booking. The next request rechecks the updated count. The event/user key prevents duplicate registration.'),
      ('When are mentor contact details visible?','After a valid request is accepted and both participants agree to share their account emails.'),
      ('What has actually been verified?','The record dated 29 November 2026 contains 50 local HTTP checks, separate eight-check session runs locally and on TiDB, and 32 hosted workflow checks. These are distinct scopes. They are not a group rehearsal or a user study.')]:
        y=h(c,q,y);y=p(c,a,y)
    y=h(c,'Before submission',y)
    y=p(c,'Print Project 2 A3 Portfolio.pdf as five A3 landscape pages at actual size. Add the cover separately if required. Check the two QR codes and keep an offline copy. Every presenter should rehearse their own demonstration and record their actual contribution evidence.',y)
    end(c,y)
    y=start(c,6,'Visual tour of the workspace')
    y=p(c,'These screenshots show saved demonstration records. The complete set of ten interface figures appears in the A3 portfolio. Use these views to practise explaining what the learner sees and what action comes next.',y)
    y=h(c,'1. Personal dashboard',y)
    used=b.draw_shot(c,'dashboard',X,y,WIDTH,225,b.crop_rect('dashboard',620))
    y-=used+8
    y=p(c,'One completed lesson out of four gives 25%. Continue learning opens the next unfinished lesson; profile interests influence recommended help.',y)
    y=h(c,'2. Resource search and community support',y)
    gap=15;cw=(WIDTH-gap)/2
    used1=b.draw_shot(c,'resources',X,y,cw,180,b.crop_rect('resources',440))
    used2=b.draw_shot(c,'community',X+cw+gap,y,cw,180,b.crop_rect('community',526))
    y-=max(used1,used2)+10
    y=p(c,'The resource library filters guides by text and topic. Community discussions retain questions and replies so that support remains available between visits. The same workspace links profiles, workshops and mentorship.',y)
    y=h(c,'3. Follow the saved result',y)
    y=p(c,'Explain the action, submit it, then point to the saved result: profile details after Save; Registered after booking; the persisted reply after posting; or the mentor decision and consent-based contact display. Use the A3 event, profile and mentorship figures as the offline fallback.',y)
    end(c,y);c.save();print(path)
if __name__=='__main__':make()
