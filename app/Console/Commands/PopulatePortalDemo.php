<?php

namespace App\Console\Commands;

use App\Models\PortalEntry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('portal:demo-content')]
#[Description('Populate the local portal with bilingual sample content and a usable demo intake')]
class PopulatePortalDemo extends Command
{
    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Demo content is available only in the local environment.');

            return self::FAILURE;
        }

        $count = DB::transaction(function (): int {
            $created = $this->publishSamples();
            $this->prepareIntake();

            return $created;
        });

        $this->info("Published {$count} new sample articles. Local demo intake is available.");

        return self::SUCCESS;
    }

    private function publishSamples(): int
    {
        $entries = [
            ['about', 'institute', 'আমাদের প্রতিষ্ঠান ও প্রশিক্ষণ', 'Our institute and training',
                'সূচনা মেডিকেল অ্যান্ড টেকনিক্যাল ট্রেনিং ইনস্টিটিউটে দক্ষতা শেখার জন্য ব্যবহারিক অনুশীলন, প্রশিক্ষকের নির্দেশনা এবং কর্মক্ষেত্রের প্রস্তুতি গুরুত্ব পায়। কোর্স, শাখা ও আবেদনের তথ্য পোর্টাল থেকে দেখা যায়।',
                'Suchana Medical and Technical Training Institute emphasizes practical learning, guided practice and preparation for work. Browse the portal for courses, branches and admission information.', '/courses'],
            ['services', 'admission-help', 'অনলাইন ভর্তি ও শিক্ষার্থী সেবা', 'Online admission and student services',
                'কোর্স ও শাখা বেছে ড্রাফট তৈরি করুন। প্রয়োজনীয় কাগজপত্র জমা দিয়ে আবেদন নম্বর দিয়ে অগ্রগতি দেখুন।',
                'Choose a course and branch, start a draft, attach the required documents and track progress using your application reference.', '/apply'],
            ['notices', 'intake-open', 'দক্ষতা প্রশিক্ষণের ভর্তি শুরু', 'Skills training admission is open',
                'উপলভ্য কোর্স, শাখা ও ব্যাচ দেখে অনলাইনে আবেদন করুন। ফি প্রযোজ্য হলে তা কোর্সের পাতায় দেখা যাবে।',
                'Review the available courses, branches and batches before applying online. The course page shows any applicable fee.', '/apply'],
            ['notices', 'upload-checklist', 'ভর্তি আবেদনের ছবি ও কাগজপত্র', 'Admission photo and document checklist',
                '৩০০×৩০০ পিক্সেলের ছবি, ১০০×৮০ পিক্সেলের স্বাক্ষর ও পরিচয়পত্র প্রস্তুত রাখুন। সংযুক্তি আপলোডের আগে ফাইলের ধরন ও আকার মিলিয়ে নিন।',
                'Prepare a 300×300 pixel photo, a 100×80 pixel signature and an identity document. Check the file type and size before uploading.', '/downloads/demo-admission-checklist'],
            ['downloads', 'admission-checklist', 'ভর্তি প্রস্তুতির তালিকা', 'Admission checklist',
                "১. কোর্স, শাখা ও ব্যাচ নির্বাচন করুন।\n২. নাম ও ঠিকানা বাংলা ও ইংরেজিতে প্রস্তুত করুন।\n৩. ছবি, স্বাক্ষর ও পরিচয়পত্রের ফাইল প্রস্তুত রাখুন।\n৪. জমা দেওয়ার আগে সব তথ্য মিলিয়ে নিন।",
                "1. Choose a course, branch and batch.\n2. Prepare names and addresses in Bangla and English.\n3. Prepare your photo, signature and identity attachment.\n4. Review the information before submitting.", '/apply'],
            ['policies', 'admission', 'ভর্তি নির্দেশিকা', 'Admission guidelines',
                'আবেদন সেশনের নির্ধারিত সময়ে জমা দিতে হয়। অফিস আবেদন ও সংযুক্তি দেখে সিদ্ধান্ত নেয়। বর্তমান আসন ও সময়সূচি কোর্সের পাতা থেকে দেখে নিন।',
                'Apply during the intake window. The office reviews applications and attachments before recording a decision. Check the course page for current capacity and schedules.', '/notices'],
            ['research', 'practical-learning', 'ব্যবহারিক প্রশিক্ষণ ও দক্ষতা মূল্যায়ন', 'Practical training and skills assessment',
                'ছোট অনুশীলন, পর্যবেক্ষণ ও প্রশিক্ষকের মতামত দিয়ে শেখার অগ্রগতি কীভাবে যাচাই করা যায়, এখানে তা তুলে ধরা হয়েছে।',
                'Short exercises, observation and trainer feedback can help assess skills and track learner progress.', '/services'],
            ['citizens-charter', 'online-admission', 'অনলাইন ভর্তি সেবা', 'Online admission charter',
                'আবেদন গ্রহণ, কাগজপত্র যাচাই ও অফিসের সিদ্ধান্ত সম্পর্কে তথ্য আবেদন ট্র্যাকিংয়ে পাওয়া যায়।',
                'Application receipt, document review and office decisions can be followed through application tracking.', '/track'],
            ['certificate-issuance', 'course-completion', 'প্রশিক্ষণ শেষে সনদ পাওয়ার ধাপ', 'How course completion certificates are issued',
                'কোর্স ও প্রয়োজনীয় উপস্থিতি সম্পন্ন হলে অফিস রেকর্ড যাচাই করে সনদ প্রকাশ করতে পারে। প্রকাশিত সনদ শিক্ষার্থীর অ্যাকাউন্টে পাওয়া যায়।',
                'After course and attendance requirements are completed, the office reviews the record and can issue a certificate. Issued certificates appear in the student account.', '/student'],
            ['certificate-information', 'verification-help', 'সার্টিফিকেট নম্বর দিয়ে যাচাই', 'Verify by certificate number',
                'সনদে দেওয়া নম্বর বা QR ব্যবহার করে প্রকাশিত রেকর্ড যাচাই করুন। সনদের নম্বর ও কোর্সের তথ্য মিলিয়ে নিন।',
                'Use the printed certificate number or QR to verify an issued record. Compare the number and course with the record shown.', '/verify'],
            ['contact', 'office-help', 'ভর্তি ও প্রশিক্ষণ সহায়তা', 'Admission and training support',
                'আবেদন, ছবি আপলোড বা সনদ বিষয়ে সহায়তা চাইলে এই পাতার ফর্মে লিখুন। আগের আবেদন থাকলে আবেদন নম্বর উল্লেখ করুন।',
                'Use the form on this page for help with admission, document uploads or certificates. Include your application reference when available.', '/contact#support-form'],
            ['faq', 'apply', 'কীভাবে অনলাইনে আবেদন করব?', 'How do I apply online?',
                'শিক্ষার্থী অ্যাকাউন্ট খুলে নিজের শাখা, কোর্স ও ব্যাচ নির্বাচন করুন। এরপর ধাপে ধাপে আবেদন পূরণ করুন।',
                'Create a student account and choose your branch, course and batch. Then complete the application.', '/apply'],
            ['faq', 'documents', 'ছবি ও স্বাক্ষর কত পিক্সেল লাগবে?', 'What sizes should the photo and signature be?',
                'ছবি ৩০০×৩০০ পিক্সেল এবং স্বাক্ষর ১০০×৮০ পিক্সেল। ফর্মে দেখানো নিয়ম অনুযায়ী পরিচয়পত্রের ফাইল দিন।',
                'Use a 300×300 pixel photo and a 100×80 pixel signature. Follow the form’s instructions for the identity attachment.', '/downloads/demo-admission-checklist'],
            ['faq', 'track', 'আবেদনের অবস্থা কোথায় দেখব?', 'Where can I check my application status?',
                'আবেদন জমার পর পাওয়া নম্বর দিয়ে ট্র্যাকিং পেজে সর্বশেষ অবস্থা দেখুন।',
                'Use the reference you receive after submitting to check the latest status on the tracking page.', '/track'],
            ['privacy', 'privacy-policy', 'গোপনীয়তা ও তথ্য ব্যবহার', 'Privacy and use of information',
                'আবেদনের জন্য ফর্মে চাওয়া তথ্যই ব্যবহার করুন। এই স্থানীয় পরিবেশে বাস্তব জাতীয় পরিচয়পত্র, ব্যাংক তথ্য বা ব্যক্তিগত নথি আপলোড করবেন না।',
                'Provide only the information requested by the form. Keep real identity, banking and private documents out of this local environment.', null],
            ['terms', 'terms-conditions', 'আবেদনের শর্তাবলি', 'Application terms and conditions',
                'আবেদন জমা দেওয়ার পর অফিসের সিদ্ধান্ত ড্যাশবোর্ডে দেখুন। আসন ও ব্যাচ নিশ্চিত হওয়ার আগে কোর্সের সময়সূচি এবং প্রযোজ্য শর্ত দেখে নিন।',
                'After submitting, check the dashboard for the office decision. Review the schedule and applicable requirements before confirming a seat or batch.', null],
            ['partners', 'skills-centre', 'দক্ষতা ও প্রশিক্ষণ কেন্দ্র', 'Skills and Training Centre',
                'দক্ষতা প্রশিক্ষণের বিষয়, আবেদন সহায়তা ও প্রশিক্ষণসংক্রান্ত সেবা দেখুন।',
                'Find information on skills training, admissions support and learner services.', '/services'],
            ['partners', 'career-desk', 'ক্যারিয়ার সহায়তা ডেস্ক', 'Career Support Desk',
                'কর্মক্ষেত্রের প্রস্তুতি ও দক্ষতা বিকাশের জন্য প্রশিক্ষণের তথ্য দেখুন।',
                'Explore training information for workplace readiness and skills development.', '/about'],
            ['partners', 'assessment-centre', 'দক্ষতা মূল্যায়ন কেন্দ্র', 'Skills Assessment Centre',
                'ব্যবহারিক অনুশীলন ও দক্ষতা মূল্যায়ন নিয়ে পাঠ ও গবেষণা দেখুন।',
                'Read about practical learning and skills assessment.', '/research'],
            ['about', 'learning-approach', 'প্রশিক্ষণের ধরন', 'How training works',
                'ক্লাসে প্রথমে প্রশিক্ষক কাজটি দেখান। এরপর দলগত অনুশীলন, ব্যক্তিগত কাজ ও মতামতের মাধ্যমে শেখা যাচাই করা হয়।',
                'A trainer demonstrates the task before learners practise in groups, work independently and receive feedback.', '/courses'],
            ['about', 'branch-network', 'প্রশিক্ষণ শাখার পরিচিতি', 'Training branch network',
                'শাখার পাতায় ছবি, ঠিকানা, ফোন ও ম্যাপ পাওয়া যায়। নিবন্ধনের আগে যে শাখায় ক্লাস করতে চান সেটি দেখে নিন।',
                'Browse campus photos, addresses, phone numbers and maps before selecting a branch at registration.', '/branches'],
            ['services', 'document-support', 'কাগজপত্র আপলোড সহায়তা', 'Document upload support',
                'ছবি বা স্বাক্ষরের মাপের সমস্যা হলে ফর্মে দেখা বার্তাটি পড়ুন। ফাইল ঠিক করে আবার আপলোড করুন।',
                'If a photo or signature is rejected, check the message beside the upload, adjust the file and try again.', '/downloads/demo-photo-guide'],
            ['services', 'attendance-support', 'উপস্থিতি ও QR সহায়তা', 'Attendance and QR support',
                'প্রশিক্ষকের দেওয়া QR খুলে চেক-ইন করুন। শেষ রেকর্ডটি ড্যাশবোর্ডের উপস্থিতি অংশে দেখুন।',
                'Open the trainer’s QR link to check in and review the resulting record in your dashboard.', '/student#my-attendance'],
            ['services', 'certificate-support', 'সনদ ও প্রিন্ট সহায়তা', 'Certificate and print support',
                'সনদ ইস্যু হলে ড্যাশবোর্ড থেকে PDF নামান। সনদ নম্বর মেলাতে যাচাই পেজ ব্যবহার করুন।',
                'Download issued certificates in your dashboard and use the verification page to check certificate numbers.', '/verify'],
            ['notices', 'orientation', 'নতুন ব্যাচের পরিচিতি ক্লাস', 'Orientation for new batches',
                'কোর্স শুরুর আগে নিজের ব্যাচের সময়সূচি দেখে নিন। পরিচিতি ক্লাসে উপস্থিতি, অনুশীলন ও মূল্যায়নের ধাপ জানানো হবে।',
                'Check your batch schedule before the course begins. The orientation covers attendance, exercises and assessment.', '/courses'],
            ['notices', 'schedule', 'সকাল ও বিকেলের ব্যাচের সময়সূচি', 'Morning and afternoon schedules',
                'নির্বাচিত কোর্সে সকাল ও বিকেলের ব্যাচ দেখা যাবে। আবেদন নিশ্চিত করার আগে ব্যাচের সময় মিলিয়ে নিন।',
                'Selected courses show morning and afternoon batches. Confirm the schedule before proceeding with an application.', '/apply'],
            ['notices', 'correction', 'আবেদনে সংশোধন চাইলে করণীয়', 'How to correct an application',
                'ড্যাশবোর্ডে আবেদন খুলে অফিসের মন্তব্য পড়ুন। সংশোধন করে প্রিভিউতে তথ্য মিলিয়ে আবার জমা দিন।',
                'Open the application in your dashboard, read the office note, make the correction and review before resubmitting.', '/student#my-applications'],
            ['notices', 'certificate-release', 'সনদ ডাউনলোড ও যাচাই', 'Downloading and verifying certificates',
                'শিক্ষার্থী ড্যাশবোর্ডে সনদ দেখুন। যাচাইয়ের জন্য PDF-এ মুদ্রিত নম্বর ব্যবহার করুন।',
                'Open your certificate in the student dashboard and use its printed number to verify the certificate record.', '/verify'],
            ['notices', 'availability', 'আসন ও আবেদনের শেষ সময়', 'Seats and application deadlines',
                'কোর্স পাতায় শাখাভেদে আসন ও শেষ সময় দেখুন। খোলা সেশন ও উপলভ্য ব্যাচ থেকে নির্বাচন করুন।',
                'Check capacity and deadlines by branch. Pick a batch in an open intake with seats available.', '/courses'],
            ['downloads', 'photo-guide', 'ছবি ও স্বাক্ষর প্রস্তুতের নিয়ম', 'Photo and signature guide',
                "১. ছবির জন্য ৩০০×৩০০ পিক্সেল।\n২. স্বাক্ষরের জন্য ১০০×৮০ পিক্সেল।\n৩. আপলোডের পাশে দেখানো ফাইলের ধরন ও আকার যাচাই করুন।",
                "1. Prepare a 300×300 pixel photo.\n2. Prepare a 100×80 pixel signature.\n3. Check the file type and size shown beside each upload.", '/apply'],
            ['downloads', 'attendance-guide', 'উপস্থিতি চেক-ইন নির্দেশিকা', 'Attendance check-in guide',
                "১. প্রশিক্ষকের QR লিংক খুলুন।\n২. শিক্ষার্থী হিসেবে লগইন করুন।\n৩. চেক-ইনের ফল ড্যাশবোর্ডে মিলিয়ে নিন।",
                "1. Open the trainer’s QR link.\n2. Sign in as a student.\n3. Check the result in your dashboard.", '/attendance/scan'],
            ['downloads', 'certificate-guide', 'সনদ যাচাইয়ের নির্দেশিকা', 'Certificate verification guide',
                "১. ড্যাশবোর্ড থেকে সনদের নম্বর নিন।\n২. যাচাই পেজে নম্বর দিন।\n৩. প্রদর্শিত কোর্স ও ইস্যুর তথ্য মিলিয়ে নিন।",
                "1. Copy the certificate number from your dashboard.\n2. Enter it on the verification page.\n3. Check the course and issuance details.", '/verify'],
            ['policies', 'attendance', 'উপস্থিতি রেকর্ডের নিয়ম', 'Attendance recording policy',
                'প্রশিক্ষক প্রতিটি ক্লাসের উপস্থিতি নথিভুক্ত করেন। ভুল দেখা গেলে ক্লাসের তারিখ ও ব্যাচ জানিয়ে যোগাযোগ করুন।',
                'Trainers record attendance for each class. Report a discrepancy with the class date and batch.', '/contact#support-form'],
            ['policies', 'document-handling', 'ভর্তি নথি ব্যবহারের নিয়ম', 'Admission document policy',
                'ফর্মে চাওয়া নথিগুলোই সংযুক্ত করুন। প্রয়োজনের অতিরিক্ত ব্যক্তিগত বা ব্যাংক তথ্য যোগ করবেন না।',
                'Attach only the documents requested by the form. Avoid supplying extra personal or banking information.', '/downloads/demo-admission-checklist'],
            ['research', 'digital-skills', 'অফিস সফটওয়্যারে শেখার অগ্রগতি', 'Learning progress in office software',
                'ফাইল তৈরি, স্প্রেডশিট ও ইমেইল লেখার কাজ আলাদা ধাপে মূল্যায়ন করলে কোন দক্ষতায় অনুশীলন দরকার তা বোঝা যায়।',
                'Assess file creation, spreadsheets and email composition separately to identify where learners need more practice.', '/courses/demo-training'],
            ['research', 'feedback-practice', 'অনুশীলনে প্রশিক্ষকের মতামত', 'Trainer feedback during practice',
                'একই কাজের প্রথম ও দ্বিতীয় চেষ্টার ফল লিখে রাখলে প্রশিক্ষক শেখার পরিবর্তন শনাক্ত করতে পারেন।',
                'Trainers can track learning progress by recording the differences between first and second attempts at the same task.', '/services'],
            ['citizens-charter', 'student-support', 'শিক্ষার্থী সহায়তা সেবা', 'Student support charter',
                'লগইন, নথি আপলোড বা আবেদন সংশোধনে সহায়তার জন্য সমস্যা ও প্রাসঙ্গিক আবেদন নম্বর উল্লেখ করুন।',
                'Request help with sign-in, document uploads or corrections. Include a description and any relevant application reference.', '/contact#support-form'],
            ['citizens-charter', 'certificate-service', 'সনদ যাচাই সেবা', 'Certificate verification charter',
                'সনদ নম্বর ব্যবহার করে প্রকাশিত রেকর্ড যাচাই করুন। নম্বর না মিললে সনদের কপি দেখে নম্বরটি আবার লিখুন।',
                'Use the certificate number to verify an issued record. If no match is found, check the number on your copy.', '/verify'],
            ['certificate-issuance', 'certificate-pdf', 'সনদের PDF নামাবেন যেভাবে', 'Download a certificate PDF',
                'ড্যাশবোর্ডের সনদ অংশে PDF ডাউনলোড বাটন চাপুন। প্রিন্ট দরকার হলে সনদের প্রিন্ট ভিউ খুলুন।',
                'Use the PDF download button in the dashboard, or open the print view when you need a paper copy.', '/student#my-certificates'],
            ['certificate-issuance', 'name-review', 'সনদে নামের বানান যাচাই', 'Review the name on a certificate',
                'নাম ও কোর্স বাংলায় এবং ইংরেজিতে মিলিয়ে নিন। ভুল হলে সনদ নম্বরসহ অফিসে জানান।',
                'Check the name and course in both languages. Contact the office with the certificate number if a correction is needed.', '/contact#support-form'],
            ['certificate-information', 'certificate-qr', 'QR দিয়ে সনদ যাচাই', 'Verify a certificate using its QR code',
                'সনদে থাকা QR স্ক্যান করলে যাচাই পেজ খুলবে। সেখানে দেখানো তথ্য সনদের সঙ্গে মিলিয়ে নিন।',
                'Scan the certificate QR and compare the verification details with the printed certificate.', '/verify'],
            ['certificate-information', 'verification-result', 'যাচাইয়ের ফল বুঝবেন যেভাবে', 'Understanding certificate verification results',
                'নম্বর পাওয়া না গেলে বানান বা ফাঁক পরীক্ষা করুন। বাতিল রেকর্ডের বার্তা পেলে অফিসে যোগাযোগ করুন।',
                'Check the spelling and spacing for an unmatched number. Contact the office if the portal reports a revoked record.', '/contact#support-form'],
            ['contact', 'account-support', 'অ্যাকাউন্ট সহায়তা', 'Account support',
                'লগইন সমস্যা হলে ব্যবহারকারীর নাম, ইমেইল বা নিবন্ধিত মোবাইল দিয়ে চেষ্টা করুন। পাসওয়ার্ড ভুলে গেলে পুনরুদ্ধার অপশন ব্যবহার করুন।',
                'Try your username, email or registered mobile number. Use password recovery if you cannot remember your password.', '/forgot-password'],
            ['contact', 'campus-visit', 'শাখায় যাওয়ার ঠিকানা', 'Find a training campus',
                'শাখার তালিকা থেকে ঠিকানা, ফোন ও ম্যাপ দেখুন। কোন শাখায় আপনার ব্যাচ তা আগে নিশ্চিত করুন।',
                'Open the branch listing for the address, phone and map. Confirm which branch hosts your batch before travelling.', '/branches'],
            ['faq', 'branch-registration', 'নিবন্ধনের সময় শাখা কীভাবে বাছব?', 'How do I select a branch at registration?',
                'কোর্স ও ঠিকানা দেখে যে শাখায় ক্লাস করতে পারবেন সেটি নিবন্ধন ফর্মে নির্বাচন করুন।',
                'Check the location and courses, then choose the branch you can attend when registering.', '/branches'],
            ['faq', 'saved-draft', 'খসড়া আবেদন আবার কীভাবে খুলব?', 'How do I resume a saved draft?',
                'ড্যাশবোর্ডের আমার আবেদন অংশে খসড়াটি খুঁজে খসড়া চালু রাখুন বাটন চাপুন।',
                'Find the draft under My applications and choose Continue draft.', '/student#my-applications'],
            ['faq', 'payment-receipt', 'পেমেন্ট রসিদ কোথায় পাওয়া যায়?', 'Where can I find a payment receipt?',
                'ফি প্রযোজ্য হলে যাচাইকৃত পেমেন্টের পরে সংশ্লিষ্ট আবেদনের পাশে রসিদের লিংক দেখা যায়।',
                'When a fee applies, its receipt becomes available beside the application after payment is verified.', '/student#my-applications'],
            ['faq', 'password-recovery', 'পাসওয়ার্ড ভুলে গেলে কী করব?', 'What if I forget my password?',
                'পাসওয়ার্ড পুনরুদ্ধার পেজে নিবন্ধিত তথ্য দিন এবং ইমেইলে পাওয়া নির্দেশনা অনুসরণ করুন।',
                'Enter your registered details on the recovery page and follow the instructions sent by email.', '/forgot-password'],
            ['privacy', 'demo-attachments', 'সংযুক্তির গোপনীয়তা', 'Attachment privacy',
                'সংযুক্তি জমা দেওয়ার আগে ফাইলের বিষয়বস্তু যাচাই করুন। এই স্থানীয় পরিবেশে বাস্তব পরিচয়পত্র বা ব্যাংকের নথি জমা দেবেন না।',
                'Review attachment contents before submitting. Keep real identity and banking documents out of this local environment.', null],
            ['terms', 'demo-fees', 'ফি ও উপবৃত্তির শর্ত', 'Fees and stipends',
                'ফি ও উপবৃত্তির শর্ত কোর্সভেদে আলাদা হতে পারে। অফিস থেকে প্রযোজ্য অঙ্ক নিশ্চিত করুন। এই স্থানীয় পরিবেশে বাস্তব টাকা পাঠাবেন না।',
                'Fees and stipend requirements may vary by course. Confirm applicable amounts with the office. Do not send real money in this local environment.', '/courses'],
            ['partners', 'community-learning', 'কমিউনিটি লার্নিং ডেস্ক', 'Community Learning Desk',
                'স্থানীয় শিক্ষার্থীদের প্রশিক্ষণ, আবেদন ও সহায়তা সেবার তথ্য দেখুন।',
                'Find training, admissions and learner support information.', '/services'],
        ];

        $published = 0;
        foreach ($entries as $position => [$kind, $slug, $titleBn, $titleEn, $bodyBn, $bodyEn, $path]) {
            $details = match ($kind) {
                'notices' => ['notice_type' => match ($slug) {
                    'intake-open', 'upload-checklist', 'correction', 'availability' => 'admission',
                    'orientation', 'schedule' => 'training',
                    'certificate-release' => 'certificate',
                    default => 'general',
                }],
                'research' => ['research_date' => today('Asia/Dhaka')->toDateString()],
                'citizens-charter' => match ($slug) {
                    'student-support' => [
                        'service_documents_bn' => 'সমস্যার বিবরণ এবং প্রযোজ্য হলে আবেদন নম্বর', 'service_documents_en' => 'Issue description and application reference when applicable',
                        'service_fees_bn' => 'বিনামূল্যে', 'service_fees_en' => 'Free',
                        'service_timing_bn' => 'সেবা ডেস্কে সময় জেনে নিন', 'service_timing_en' => 'Ask the service desk for the current response time',
                        'service_contact_bn' => 'শিক্ষার্থী সহায়তা ফর্ম', 'service_contact_en' => 'Student support form',
                    ],
                    'certificate-service' => [
                        'service_documents_bn' => 'সনদ নম্বর বা QR', 'service_documents_en' => 'Certificate number or QR code',
                        'service_fees_bn' => 'বিনামূল্যে', 'service_fees_en' => 'Free',
                        'service_timing_bn' => 'অনলাইনে তাৎক্ষণিক', 'service_timing_en' => 'Immediately online',
                        'service_contact_bn' => 'সনদ যাচাই পেজ', 'service_contact_en' => 'Certificate verification page',
                    ],
                    default => [
                        'service_documents_bn' => 'ছবি, স্বাক্ষর ও পরিচয়পত্রের ফাইল', 'service_documents_en' => 'Photo, signature and identity document',
                        'service_fees_bn' => 'ফি প্রযোজ্য হলে কোর্সের পাতায় দেখুন', 'service_fees_en' => 'See the course page for any applicable fee',
                        'service_timing_bn' => 'আবেদনের অবস্থা ট্র্যাকিংয়ে দেখুন', 'service_timing_en' => 'Check the tracking page for review progress',
                        'service_contact_bn' => 'ভর্তি সহায়তা ফর্ম', 'service_contact_en' => 'Admission support form',
                    ],
                },
                default => null,
            };
            $entry = PortalEntry::firstOrCreate(['kind' => $kind, 'slug' => 'demo-'.$slug], [
                'title_bn' => $titleBn, 'title_en' => $titleEn, 'body_bn' => $bodyBn, 'body_en' => $bodyEn,
                'position' => $position + 100, 'details' => $details, 'published_at' => now(),
                'destination_url' => $path === null ? null : url($path),
            ]);
            $published += (int) $entry->wasRecentlyCreated;
        }

        return $published;
    }

    private function prepareIntake(): void
    {
        $branches = [
            ['sylhet', 'সিলেট', 'Sylhet', 'গোলাপগঞ্জ', 'Golapganj'],
            ['chattogram', 'চট্টগ্রাম', 'Chattogram', 'পটিয়া', 'Patiya'],
            ['rajshahi', 'রাজশাহী', 'Rajshahi', 'পবা', 'Paba'],
            ['khulna', 'খুলনা', 'Khulna', 'দুমুরিয়া', 'Dumuria'],
        ];
        $courses = [
            ['driving', 'ড্রাইভিং ও সড়ক নিরাপত্তা', 'Driving and Road Safety', '৮ সপ্তাহ', '8 weeks', 'যানবাহনের প্রাথমিক পরীক্ষা ও নিরাপদ সড়ক আচরণ অনুশীলন।', 'Practise basic vehicle checks and safe road behaviour.'],
            ['training', 'কম্পিউটার ও অফিস অ্যাপ্লিকেশন', 'Computer and Office Applications', '১২ সপ্তাহ', '12 weeks', 'ডকুমেন্ট, স্প্রেডশিট, ফাইল ব্যবস্থাপনা ও ইমেইল অনুশীলন।', 'Practise documents, spreadsheets, file management and email.'],
            ['english', 'কর্মক্ষেত্রের ইংরেজি', 'English for Work', '৬ সপ্তাহ', '6 weeks', 'পরিচয়, সাক্ষাৎকার এবং কর্মক্ষেত্রের কথোপকথন অনুশীলন।', 'Practise introductions, interviews and conversations at work.'],
            ['housekeeping', 'হাউসকিপিং ও অতিথিসেবা', 'Housekeeping and Guest Service', '৮ সপ্তাহ', '8 weeks', 'পরিচ্ছন্নতা পরিকল্পনা, কক্ষ প্রস্তুতি ও অতিথিসেবা অনুশীলন।', 'Practise cleaning schedules, room preparation and guest service.'],
            ['first-aid', 'প্রাথমিক চিকিৎসা ও কর্মস্থলের নিরাপত্তা', 'First Aid and Workplace Safety', '৪ সপ্তাহ', '4 weeks', 'ঝুঁকি শনাক্তকরণ, জরুরি অবস্থায় সহায়তা ডাকা ও প্রাথমিক চিকিৎসার অনুশীলন।', 'Practise spotting risks, calling for help and basic first aid procedures.'],
        ];
        foreach ($courses as $position => [$slug, $bn, $en, $durationBn, $durationEn, $summaryBn, $summaryEn]) {
            $identity = ['code' => 'demo-'.$slug];
            $this->insert('courses', $identity, ['title_bn' => $bn, 'title_en' => $en, 'position' => $position, 'is_active' => true]);
            $this->fillMissing('courses', $identity, ['duration_bn' => $durationBn, 'duration_en' => $durationEn, 'level' => 'Foundation',
                'summary_bn' => $summaryBn, 'summary_en' => $summaryEn,
                'eligibility_bn' => 'মৌলিক পড়া ও লেখার দক্ষতা।', 'eligibility_en' => 'Basic literacy.',
            ]);
        }

        $session = ['code' => 'demo-intake'];
        $this->insert('admission_sessions', $session, [
            'title_bn' => 'দক্ষতা প্রশিক্ষণ সেশন', 'title_en' => 'Skills Training Intake',
            'opens_at' => now()->subDay(), 'closes_at' => now()->addMonths(6), 'age_reference_date' => today('Asia/Dhaka')->toDateString(),
            'published_at' => now(),
        ]);
        $sessionId = DB::table('admission_sessions')->where($session)->value('id');
        $this->insert('admission_form_versions', ['admission_session_id' => $sessionId, 'version' => 1], [
            'declaration_bn' => 'আবেদন জমা দেওয়ার আগে তথ্য ও সংযুক্তি যাচাই করেছি। এই স্থানীয় পরিবেশে আমি শুধু অনুশীলনের তথ্য ব্যবহার করছি।',
            'declaration_en' => 'I have reviewed the application and attachments before submission. I am using practice information in this local environment.',
            'document_rules' => json_encode(['identity_document' => 'nid', 'identity_sides' => 'single', 'education_document' => true], JSON_THROW_ON_ERROR),
            'published_at' => now(),
        ]);

        foreach ($branches as $position => [$slug, $bn, $en, $areaBn, $areaEn]) {
            $this->insert('districts', ['code' => $slug], ['name_bn' => $bn, 'name_en' => $en]);
            $district = DB::table('districts')->where('code', $slug)->value('id');
            $geography = ['district_id' => $district, 'code' => 'demo-'.$slug];
            $this->insert('upazilas', $geography, ['name_bn' => $areaBn, 'name_en' => $areaEn]);
            $branch = ['code' => 'demo-'.$slug];
            $this->insert('branches', $branch, ['name_bn' => $bn.' শাখা', 'name_en' => $en.' Branch', 'position' => $position, 'is_active' => true]);
            $this->fillMissing('branches', $branch, [
                'upazila_id' => DB::table('upazilas')->where($geography)->value('id'),
                'address_bn' => $areaBn.', '.$bn.'', 'address_en' => $areaEn.', '.$en.'',
            ]);
            $branchId = DB::table('branches')->where($branch)->value('id');
            foreach ($courses as [$course]) {
                $hasSecondBatch = in_array($course, ['housekeeping', 'first-aid'], true);
                $offering = ['admission_session_id' => $sessionId, 'branch_id' => $branchId,
                    'course_id' => DB::table('courses')->where('code', 'demo-'.$course)->value('id')];
                $this->insert('admission_offerings', $offering, [
                    'capacity' => 24, 'fee_minor' => $course === 'first-aid' ? 50000 : 0, 'is_active' => true,
                    'stipend_rules' => $course === 'housekeeping' ? '{"male":450000,"female":650000,"third_gender":650000}' : null,
                    'payment_instructions_bn' => $course === 'first-aid' ? 'পেমেন্ট অনুশীলনের জন্য। বাস্তব টাকা পাঠাবেন না।' : null,
                    'payment_instructions_en' => $course === 'first-aid' ? 'Payment practice only. Do not send real money.' : null,
                ]);
                $offeringId = DB::table('admission_offerings')->where($offering)->value('id');
                $this->insert('batches', ['admission_offering_id' => $offeringId, 'code' => 'demo-morning'], [
                    'title_bn' => 'সকালের ব্যাচ', 'title_en' => 'Morning Batch',
                    'schedule_bn' => 'রবি ও মঙ্গলবার, সকাল ১০টা–দুপুর ১২টা', 'schedule_en' => 'Sunday and Tuesday, 10 am to noon',
                    'capacity' => $hasSecondBatch ? 12 : 24, 'is_active' => true,
                ]);
                if ($hasSecondBatch) {
                    $this->insert('batches', ['admission_offering_id' => $offeringId, 'code' => 'demo-afternoon'], [
                        'title_bn' => 'বিকেলের ব্যাচ', 'title_en' => 'Afternoon Batch',
                        'schedule_bn' => 'সোম ও বুধবার, বিকেল ৩টা–৫টা', 'schedule_en' => 'Monday and Wednesday, 3 pm to 5 pm',
                        'capacity' => 12, 'is_active' => true,
                    ]);
                }
            }
        }
    }

    /** @param array<string, mixed> $identity @param array<string, mixed> $values */
    private function insert(string $table, array $identity, array $values): void
    {
        DB::table($table)->insertOrIgnore($identity + $values + ['created_at' => now(), 'updated_at' => now()]);
    }

    /** @param array<string, mixed> $identity @param array<string, mixed> $values */
    private function fillMissing(string $table, array $identity, array $values): void
    {
        foreach ($values as $field => $value) {
            DB::table($table)->where($identity)->whereNull($field)->update([$field => $value, 'updated_at' => now()]);
        }
    }
}
