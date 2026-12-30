import { pageMeta } from "@/lib/seo";
import Link from "next/link";
import LegalPage, {
  COMPANY,
  Mail,
  SUPPORT_EMAIL,
  type LegalSection,
} from "@/components/LegalPage";

export const metadata = pageMeta(
  "/privacy",
  "Privacy Policy",
  "How Chirp protects your privacy: no ads, no third-party trackers, chats that are never saved, and progress that stays on your device. Plain-language details inside.",
);

const P = ({ children }: { children: React.ReactNode }) => <p>{children}</p>;
const UL = ({ items }: { items: React.ReactNode[] }) => (
  <ul className="list-disc space-y-1 pl-5">
    {items.map((it, i) => (
      <li key={i}>{it}</li>
    ))}
  </ul>
);

const SECTIONS: LegalSection[] = [
  {
    heading: "Who we are",
    body: (
      <P>
        Chirp is operated by {COMPANY}, Sacramento, California, USA
        (&quot;we,&quot; &quot;us&quot; or &quot;our&quot;). This Privacy Policy
        explains what information the Chirp website and Chirp guide (the
        &quot;Service&quot;) handle, how it is used, and the choices you have.
        It is part of our{" "}
        <Link href="/terms" className="underline">
          Terms of Use
        </Link>
        .
      </P>
    ),
  },
  {
    heading: "Children under 13 (COPPA)",
    body: (
      <>
        <P>
          Chirp is not directed to children under 13, and we do not
          knowingly collect, use or disclose personal information from children
          under 13, in line with the U.S. Children&apos;s Online Privacy
          Protection Act (COPPA).
        </P>
        <UL
          items={[
            "Everyone confirms they are 13 or older when they create an account, open a gift or group code, or sign up for the daily inspiration email, and anyone who buys a gift or group codes confirms that each person they give one to is 13 or older.",
            "If we learn that we have received personal information from a child under 13, we will delete it promptly.",
            "Parents or guardians who believe their child under 13 has used Chirp can contact us at " +
              SUPPORT_EMAIL +
              " and we will help remove any information. Clearing the browser data on the child's device also removes everything Chirp saved there.",
          ]}
        />
      </>
    ),
  },
  {
    heading: "Information we do not collect",
    body: (
      <>
        <P>
          We designed Chirp to work with as little information as possible.
          We do not:
        </P>
        <UL
          items={[
            "ask for your full name, phone number, home address, school or photo (your account needs only an email address and a password);",
            "use advertising, ad trackers or third-party analytics, or use cookies to track you (we use one sign-in cookie only to keep you logged in);",
            "sell or rent your personal information, or share it for targeted advertising; or",
            "keep a copy of your chat conversations on our servers.",
          ]}
        />
      </>
    ),
  },
  {
    heading: "Information saved on your device",
    body: (
      <>
        <P>
          Some information is saved only in your own browser, using its built-in
          storage:
        </P>
        <UL
          items={[
            "your optional nickname, your daily mood check-ins, which skills you marked as practiced or saved to your coping kit, which meditations you finished and articles you read, your practice streak, and your settings, such as whether Chirp uses plain talk or DBT terms and which features you turned off (kept until you clear your browser data);",
            "during a visit, a short list of the kinds of pages you viewed (for example \"articles\" or \"faq\"), kept only in that browser tab and used as described under How visitors find Chirp;",
            "a small note of the first day and the last day, week and month this browser visited, used only to count anonymous daily, weekly and monthly visits as described below; and",
            "your current chat conversation (kept only for your browser session and removed when you close the tab, tap Start over, or use the quick-exit button).",
          ]}
        />
        <P>
          We cannot see or access this information, except the practice
          totals you choose to share (see Sharing your progress below). Anyone using the same device
          may be able to, so please use a private window on shared devices.
        </P>
      </>
    ),
  },
  {
    heading: "Information we process to run Chirp",
    body: (
      <>
        <P>
          When you chat with Chirp, the following is sent over an encrypted
          (HTTPS) connection to our server:
        </P>
        <UL
          items={[
            "the recent messages in your current conversation (which can include your nickname if Chirp greeted you by it), and",
            "the mood you picked today, if any.",
          ]}
        />
        <P>
          Our server checks the latest message for crisis words so it can show
          safety resources, then passes the conversation to our AI service
          provider to create Chirp&apos;s reply. The reply is sent back to your
          browser. We do not store the conversation. Our AI service provider
          processes it on our behalf to produce the reply, is not permitted to
          use it to train its models, and may keep it for a limited time under
          its own policies for safety and abuse monitoring before deleting it.
        </P>
        <P>
          <strong>Please do not share personal details</strong>, such as your
          full name, address, phone number, school, passwords or other
          people&apos;s private information, in the chat.
        </P>
      </>
    ),
  },
  {
    heading: "Sharing your progress (only if you choose to)",
    body: (
      <>
        <P>
          If you work with a therapist, DBT group or program, you can choose to
          share your practice with them. Nothing is shared unless you make a
          one-time code in Settings, under Share my progress, and give it to
          them. The code works once and expires after 24 hours.
        </P>
        <UL
          items={[
            "While you share, our server keeps how many minutes you were active in Chirp each day and which skills you completed, and shows them only to the people you shared with, starting from the day you shared.",
            "They never see your chats with Chirp, your moods, diary cards, notes, nickname or anything you type.",
            "They see the label they gave you (for example your initials), not your email address.",
            "They may suggest a setting, such as plain talk or DBT terms. You will see who suggested it, and your own choice always wins.",
            "If a group or partner provides your Chirp and offers sharing, you can choose to share with them in one tap. Workplaces and some programs see only how many people joined, never anything about any one person.",
            "You can stop sharing with anyone at any time in Settings. When you stop sharing with everyone, we delete your stored practice totals. Totals older than 120 days are deleted automatically.",
          ]}
        />
      </>
    ),
  },
  {
    heading: "Technical information",
    body: (
      <P>
        Like almost every website, our hosting provider automatically records
        basic technical information when your browser requests a page, such as
        IP address, browser type, the page requested and the date and time. This
        is used to deliver the site, keep it secure, prevent abuse and see
        overall traffic, and is kept for a limited time. To prevent misuse, our
        server also briefly uses a scrambled (hashed) form of your IP address to
        limit how many messages can be sent per minute; this record is discarded
        within minutes.
      </P>
    ),
  },
  {
    heading: "Anonymous usage counts",
    body: (
      <>
        <P>
          To understand how Chirp is used and improve it, our own server keeps
          anonymous daily totals, for example how many devices visited, which
          pages were viewed, how many chats were started, which skills were
          practiced, which moods were picked and how many meditations were
          finished. When you do something in Chirp, your browser asks our
          server to add 1 to the matching total.
        </P>
        <UL
          items={[
            "These totals never include your name, nickname, chat messages, IP address, a cookie, a device ID or any other identifier, so they cannot be linked to you or to each other.",
            "We do not use third-party analytics or advertising tools, and the totals are not shared with or sold to anyone.",
            "If your browser sends a Global Privacy Control signal, nothing is counted.",
          ]}
        />
      </>
    ),
  },
  {
    heading: "How visitors find Chirp",
    body: (
      <>
        <P>
          To learn which pages help people decide whether Chirp is right for them, the website notes,
          during one visit, the kinds of pages viewed (such as &quot;home&quot;, &quot;articles&quot; or
          &quot;gift&quot;), the type of device (phone, tablet or computer) and the kind of site you came
          from (such as &quot;google&quot; or &quot;direct&quot;). These are added to the anonymous totals above.
        </P>
        <P>
          If you start a membership during that visit, that short list is stored with your account so we
          can see which pages lead to members who stay. It never includes full web addresses, what you
          typed, your IP address or a device ID, and it is never used for advertising.
        </P>
      </>
    ),
  },
  {
    heading: "Free access and program accounts",
    body: (
      <P>
        Some people use Chirp without paying, such as testers, reviewers, and clinicians or staff in a
        free program year. For these accounts only, we keep simple daily counts of sign-ins, chats
        started, visits and approximate minutes, so we can see whether the free access is being used.
        These counts never include what anyone types or says to Chirp.
      </P>
    ),
  },
  {
    heading: "Information you send us",
    body: (
      <>
        <P>When you contact us or apply for something, we keep what you send so we can answer and keep a record:</P>
        <UL
          items={[
            "Support requests, from the contact form or email: your name if you give it, your email and your message, plus our private notes and replies.",
            "Applications for Chirp Pro or a free program year: your name, work email, role, organization, setting, website or profile, any license details you choose to give, your answers to the application, and later your answers to the program survey.",
            "Partner, program, press and setup requests: the contact details and organization information you give.",
          ]}
        />
        <P>
          We use this only to respond, review applications, run the program and improve Chirp. You can
          ask us to delete it at any time, unless we need to keep it for legal or accounting reasons.
        </P>
      </>
    ),
  },
  {
    heading: "Emails we send",
    body: (
      <P>
        We send emails from Chirp Support (support@playchirp.com) only about your account and the
        things you asked for: a welcome email when you join or open a code, password reset links,
        membership and billing notices, replies to your messages, and, for program members, survey
        reminders. If you sign up for the free daily inspiration email, we send that too (see below). We
        do not send advertising emails without your permission.
      </P>
    ),
  },
  {
    heading: "Daily inspiration email",
    body: (
      <P>
        Anyone 13 or older can sign up for a free daily email, with or without a Chirp account. We ask
        you to confirm by email first. We keep your email address, the dates you signed up and
        confirmed, the page you signed up on and how many of these emails we have sent you, and we use
        them only to send this email. The emails contain no tracking, so we can&apos;t see whether you
        open them. Every email has a link to stop, and when you use it we delete your address from the
        list right away. Sign-ups that are never confirmed are deleted after 7 days.
      </P>
    ),
  },
  {
    heading: "How we use information",
    body: (
      <UL
        items={[
          "to provide the Service, including generating Chirp's replies and suggesting skills;",
          "to show crisis and safety resources when a message suggests someone may be at risk;",
          "to understand, in anonymous totals only, which features are used so we can improve Chirp;",
          "to keep the Service secure, reliable and free from abuse, and to fix problems; and",
          "to comply with the law and protect the rights and safety of our users and others.",
        ]}
      />
    ),
  },
  {
    heading: "Who we share information with",
    body: (
      <>
        <P>We share information only as needed to run the Service:</P>
        <UL
          items={[
            "Service providers who work on our behalf under contracts that limit how they use it: our website and email hosting provider, our AI service provider (Anthropic), our payment processor (Stripe), which handles card details directly so we never see or store full card numbers, and the business tools we use to keep private membership and payment records, such as a spreadsheet in Google Workspace.",
            "People you choose to share with: if you share your progress, they see only what is described under Sharing your progress.",
            "Legal and safety reasons: if required by law, court order or other legal process, or when we believe in good faith that disclosure is needed to protect someone's life or safety.",
            "Business transfers: if Chirp is involved in a merger, acquisition or sale of assets, subject to this Privacy Policy.",
          ]}
        />
      </>
    ),
  },
  {
    heading: "Review sites",
    body: (
      <P>
        Our Trustpilot and Product Hunt badges are plain links kept on our own site, so they load
        nothing from those companies until you click one. If you leave a review there, that
        site&apos;s own terms and privacy policy apply.
      </P>
    ),
  },
  {
    heading: "Your account",
    body: (
      <P>
        To use Chirp you create an account with an email address and a
        password. We store your email, a scrambled (hashed) version of your
        password that we can&apos;t read, which plan you chose, and your
        subscription status from our payment processor. We use your email only
        to run your account, such as welcome and password reset
        emails and important notices about your membership. We do not link your account to your
        chats: conversations are never saved, and each chat starts fresh. You
        can ask us to delete your account at any time by emailing us.
      </P>
    ),
  },
  {
    heading: "Subscriptions and payments",
    body: (
      <P>
        Chirp is a paid subscription with a free trial. Payments are handled by our payment processor,
        which collects the billing details needed to charge you (such as name,
        email, billing address and card details) under its own privacy policy.
        We receive only what we need to manage the subscription, such as its
        status and the email used, and keep it for as long as the subscription
        is active and as required for tax and accounting.
      </P>
    ),
  },
  {
    heading: "Gifts and group codes",
    body: (
      <P>
        When someone pays for another person&apos;s Chirp, we keep the billing contact&apos;s name and email,
        the name of their practice or program if they give one, any short note they add to a gift, and
        the gift codes. If they ask us to email a gift, we use the recipient&apos;s email only to send
        that one message. Billing messages go only to the billing contact. A sponsor sees only whether
        each code has been used and when. We never show a sponsor a member&apos;s email, chats, moods
        or progress.
      </P>
    ),
  },
  {
    heading: "How long we keep information",
    body: (
      <P>
        We keep information only as long as needed for the purposes above. Chat
        conversations are not stored by us. Information on your device stays
        until you clear it. Shared practice totals are kept only while you
        share, and for at most 120 days. Usage counts for free access and program accounts are
        kept while the account is active and for up to 12 months after. Support requests and
        applications are kept as long as needed to help you and run the program. Hosting logs and any subscription records are kept
        for limited periods for security, legal and accounting reasons and then
        deleted.
      </P>
    ),
  },
  {
    heading: "Security",
    body: (
      <P>
        We use reasonable safeguards to protect information, including encrypted
        connections, keeping our AI service key out of public view, and
        collecting as little as possible. No system is completely secure, so we
        cannot guarantee absolute security.
      </P>
    ),
  },
  {
    heading: "Your choices and rights",
    body: (
      <>
        <UL
          items={[
            "You can use Chirp without giving a nickname.",
            "You can delete everything Chirp saved on your device at any time by clearing your browser's site data, and end a chat with Start over or the quick-exit button.",
            "Depending on where you live (for example California, other U.S. states, or the European Economic Area and UK), you may have rights to access, correct, delete or get a copy of your personal information, to opt out of its sale or sharing (we do neither), and not to be treated differently for using these rights.",
          ]}
        />
        <P>
          To make a request, email <Mail to={SUPPORT_EMAIL} />. Because we
          keep very little and never keep chat records, we may have little
          information that can be linked to you. We will respond within the time
          required by law and will not discriminate against you for making a
          request.
        </P>
      </>
    ),
  },
  {
    heading: "Teens 13 to 17",
    body: (
      <P>
        We never sell or share the personal information of anyone under 18, and
        we do not use it for advertising or profiling. If you are under 18, we
        encourage you to review this policy with a parent or guardian.
      </P>
    ),
  },
  {
    heading: "International users",
    body: (
      <P>
        Chirp is operated in the United States, and information may be
        processed in the United States and other countries where our service
        providers operate. By using the Service, you understand that your
        information may be transferred to and processed in these places.
      </P>
    ),
  },
  {
    heading: "Changes to this policy",
    body: (
      <P>
        We may update this Privacy Policy from time to time. We will change the
        effective date above and, for important changes, show a notice in the
        Service. If we ever want to use information in a way that is materially
        different from what this policy says, we will ask for consent where
        required.
      </P>
    ),
  },
  {
    heading: "Contact us",
    body: (
      <P>
        Questions or requests about privacy? Email <Mail to={SUPPORT_EMAIL} />.{" "}
        {COMPANY}, Sacramento, California, USA.
      </P>
    ),
  },
];

export default function PrivacyPage() {
  return (
    <LegalPage
      title="Privacy Policy"
      intro={
        <p>
          Your privacy matters, especially when you are talking about feelings.
          In short: Chirp is for ages 13 and up, your account needs only
          an email and password, and Chirp does not use ads or third-party trackers, does not sell
          your information, and does not keep your chat conversations.
        </p>
      }
      sections={SECTIONS}
    />
  );
}
