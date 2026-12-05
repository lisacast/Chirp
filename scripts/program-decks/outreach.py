from docx import Document
from docx.shared import Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH

SIGN = ['Lisa, Chirp Support', 'support@playchirp.com']
P = [
 ('Chirp for Families', 'playchirp.com/families', '#C2571A',
  'Parenting groups, family resource centers, foster and kinship agencies, school parent groups, faith communities, and parents you know personally.',
  'A calmer way through hard moments at home',
  ['Hi {first name},',
   'Most families I talk to describe the same moments: the argument that keeps repeating, the door that slams, the quiet after a fight when nobody knows how to start again.',
   'Chirp for Families gives each person 13 and up their own place to practice simple skills for big feelings, and gives the whole family the same words for hard moments. It respects every kind of family: one parent or two, grandparents raising grandkids, foster and kinship families, blended families and chosen family.',
   'If you work with families, I’d love to set up codes for the people you serve, so each person gets their own Chirp. It takes a short call, and nothing is due until you’re ready.',
   'You can see it here: playchirp.com/families'],
  'Every family has its hard moments. The argument that keeps repeating. The door that slams. The quiet afterward when nobody knows how to start again.\n\nChirp for Families gives each person 13 and up their own place to practice skills for big feelings, and gives everyone the same simple words for the hard moments. Two parents or one, grandparents raising grandkids, foster and kinship families, two homes, chosen family: all of you belong here.\n\nplaychirp.com/families',
  'Chirp for Families helps parents, caregivers and teens 13 and up practice the same simple skills for big feelings, hard talks and making up after a fight. Each person gets their own account and a space that’s all their own. Give Chirp as a gift, or ask about codes for the families your program serves at playchirp.com/families.'),
 ('Chirp for Education', 'playchirp.com/education', '#2563EB',
  'School counselors, school psychologists and social workers, teachers, coaches, after-school and youth program staff, principals and district wellness leads.',
  'A free year of Chirp Pro for your work with students',
  ['Hi {first name},',
   'A student melting down in class. A kid who won’t talk after a fight at lunch. A parent who is upset on the phone. You handle these moments every week, often with no time to prepare.',
   'Chirp for Education gives school counselors, teachers and youth staff a free year of Chirp Pro. You describe the situation in general terms, never names, and Chirp helps you plan what to say and do, practice the conversation first, and print a simple handout for the student. Students 13 and up can use Chirp themselves, and they choose whether to share their practice with you. Their chats always stay private.',
   'There’s no license needed and no card. The one thing I ask in return is a short survey after two months.',
   'You can apply in about three minutes here: playchirp.com/education'],
  'Educators handle hard moments every day, usually without a minute to prepare.\n\nChirp for Education gives school counselors, teachers and youth staff a free year of Chirp Pro to plan what to say in the moments that matter: a meltdown in class, a student who won’t talk, an upset parent on the phone. Practice the conversation first, then hand students simple skills they can use on their own.\n\nNo license needed. One short survey after two months.\n\nplaychirp.com/education',
  'Chirp for Education offers school counselors, teachers and youth staff a free year of Chirp Pro to plan and practice hard moments with students, plus a skills app for students 13 and up. Places are approved by hand, with one short survey after two months. Apply at playchirp.com/education.'),
 ('Chirp Frontline', 'playchirp.com/frontline', '#C8414F',
  'Police and sheriff’s peer support teams, fire and EMS wellness coordinators, dispatch center supervisors, chaplains, street outreach teams, shelter and housing program managers.',
  'For the people who show up first',
  ['Hi {first name},',
   'Your team walks into other people’s worst moments every day, then goes home and tries to sleep.',
   'Chirp Frontline does two jobs. On the job, it helps responders, outreach workers and shelter staff handle difficult people in stressful situations: plan what to say, stay calm when someone is yelling or shutting down, and hold a limit kindly. After the call, it helps them come back down, so the shift doesn’t ride home with them. It’s private by design: for staff codes, your agency sees how many people joined, never what anyone said or how any one person uses it.',
   'Peer support leads, trainers, supervisors and shelter staff can apply for a free year of Chirp Pro to plan and rehearse hard conversations. Shelters can also offer Chirp to residents 13 and up, in any web browser.',
   'Chirp isn’t crisis intervention training or a fitness-for-duty tool, and it never replaces your training or peer support program. It sits alongside them.',
   'More here: playchirp.com/frontline'],
  'Officers, firefighters, EMTs, dispatchers, outreach workers and shelter staff walk into other people’s worst moments every day.\n\nChirp Frontline helps in two ways:\n1. On the job: handle difficult people in stressful situations, from someone yelling to someone who has shut down.\n2. After the call: come back down, so it doesn’t ride home with you.\n\nPrivate by design.\n\nPeer support leads and shelter staff can apply for a free year of Chirp Pro.\n\nplaychirp.com/frontline',
  'Chirp Frontline does two jobs for police, fire, EMS, dispatchers, outreach workers and shelter staff: handling difficult people in stressful situations, and coming back down after a tough call. Staff use it privately. Peer support leads and shelter staff can apply for a free year of Chirp Pro, and shelters can offer Chirp to residents 13 and up. playchirp.com/frontline'),
 ('Chirp for Work', 'playchirp.com/work', '#B45309',
  'HR and people leaders, wellbeing and benefits managers, team leads, small business owners, nonprofit directors.',
  'Better conversations at work, in every direction',
  ['Hi {first name},',
   'Most stress at work comes down to a few hard moments: feedback nobody wants to give, a meeting that goes sideways, a deadline that can’t be met.',
   'Chirp for Work gives managers and teams the same simple skills for staying calm, listening well and asking clearly. Managers practice hard conversations before they happen. Teams practice “managing up”: asking for what they need, pushing back on a deadline and disagreeing respectfully.',
   'Each person uses Chirp privately. Your company sees how many people joined, never what anyone said. It’s $4.99 a month for each person who joins, with no long-term contract, and it works alongside your EAP.',
   'If it would help, I’d be glad to set up a short call: playchirp.com/work'],
  'The hardest part of most jobs isn’t the work. It’s the conversations.\n\nChirp for Work helps managers give feedback calmly and steady a meeting that’s going sideways, and helps teams manage up: ask for what they need, say no without burning bridges, and keep cool under pressure. Everyone practices privately, in plain words, any hour.\n\nplaychirp.com/work',
  'Chirp for Work gives managers and teams simple skills for hard conversations in every direction, including managing up. Each person uses Chirp privately; employers see how many joined, never what anyone said. $4.99 a month per person who joins, no long-term contract. playchirp.com/work'),
 ('Chirp Campus', 'playchirp.com/campus', '#15803D',
  'Students first (the social post speaks to them). Emails go to college counseling centers, residence life, student success and first-year programs, TRIO and first-gen programs, athletics, community colleges and young adult programs.',
  'Skills for the years when everything changes at once',
  ['Hi {first name},',
   'First year away from home, a roommate who won’t talk, finals, a breakup, the late-night “maybe I don’t belong here.” Students bring all of it to your office, and the waitlist is long.',
   'Chirp Campus is a skills app for your students, in plain words, that they can open at 2 a.m. for loneliness, stress, roommates and big feelings. For your staff, there’s a free year of Chirp Pro: counselors, advisors, residence life and student success staff can use it to plan hard conversations and make simple handouts.',
   'Many campuses start with one residence hall, team or first-year program. Students choose whether to share their practice, and nobody at the school ever sees their chats.',
   'More here: playchirp.com/campus'],
  'College is the season when everything changes at once: new place, new people, new pressure.\n\nChirp Campus is for students: a skills app for loneliness, stress, roommate conflict and the 2 a.m. spiral. Plain words, any hour, and your chats stay yours. Try it free for 14 days.\n\nWork at a college? Your counseling or student success team can apply for a free year of Chirp Pro.\n\nplaychirp.com/campus',
  'Chirp Campus is a skills app for college students: loneliness, stress, roommates and big feelings, any hour, in plain words. Colleges can bring in Chirp Pro with a free year for counselors, advisors and residence life staff, and can cover Chirp for students, starting with one hall, team or program. playchirp.com/campus'),
]

doc = Document()
st = doc.styles['Normal']; st.font.name = 'Calibri'; st.font.size = Pt(11)
st.paragraph_format.space_after = Pt(6); st.paragraph_format.line_spacing = 1.15

def color(hexs): return RGBColor.from_string(hexs.lstrip('#'))

h = doc.add_heading('Chirp programs: outreach copy', 0)
doc.add_paragraph('Ready-to-use emails, social posts and short blurbs for Chirp for Families, Chirp for Education, Chirp Frontline, Chirp for Work and Chirp Campus. Replace {first name} before sending. Each program has its own page at playchirp.com, plus a short deck (PowerPoint and PDF) in the same folder.')
doc.add_paragraph('A few reminders for every message: Chirp is a skills practice app for ages 13 and up, not therapy or a medical service. Keep the language plain, lead with the moments people recognize, and never share promo or free codes. Free years are approved by hand.')

for name, url, col, who, subj, email, post, blurb in P:
    doc.add_page_break()
    hd = doc.add_heading(name, 1)
    for r in hd.runs: r.font.color.rgb = color(col)
    p = doc.add_paragraph(); r = p.add_run('Page: '); r.bold = True; p.add_run(url)
    p = doc.add_paragraph(); r = p.add_run('Who to reach: '); r.bold = True; p.add_run(who)
    doc.add_heading('Email', 2)
    p = doc.add_paragraph(); r = p.add_run('Subject: '); r.bold = True; p.add_run(subj)
    for line in email: doc.add_paragraph(line)
    doc.add_paragraph('Warmly,')
    for line in SIGN: doc.add_paragraph(line).paragraph_format.space_after = Pt(0)
    doc.add_heading('LinkedIn or Facebook post', 2)
    for para in post.split('\n\n'): doc.add_paragraph(para)
    doc.add_heading('Short blurb for newsletters and directories', 2)
    doc.add_paragraph(blurb)

doc.add_page_break()
doc.add_heading('Questions about any program?', 1)
doc.add_paragraph('Write any time. Every program is set up by hand, so the people you reach always talk to a real person.')
for line in SIGN: doc.add_paragraph(line).paragraph_format.space_after = Pt(0)
doc.save('/mnt/project-files/chirp-programs/Chirp-Programs-Outreach.docx')
print('ok')
