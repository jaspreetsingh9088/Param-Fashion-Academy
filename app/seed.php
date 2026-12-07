<?php
/** First-run content. Everything here is editable later from /admin. */

function seed_install(): void {
    if (!kv_enabled() && !is_dir(DATA)) mkdir(DATA, 0755, true);
    $now = date('c');

    store_put('settings', [
        'site_name' => 'Param Fashion Academy',
        'tagline' => 'Stitching, Embroidery & Boutique Course in Dera Bassi',
        'site_url' => '',
        'city' => 'Dera Bassi',
        'phone' => '7696468617',
        'phone2' => '6284804402',
        'whatsapp' => '7696468617',
        'email' => '',
        'notify_email' => '',
        'address' => ['street' => '2nd Floor, Tehsil Road, near Bus Stand & Ashoka Hospital', 'city' => 'Dera Bassi', 'state' => 'Punjab', 'pin' => '140507'],
        'hours' => '',
        'hours_schema' => [],
        'map_link' => 'https://www.google.com/maps/search/?api=1&query=Tehsil+Road+near+Ashoka+Hospital+Dera+Bassi+Punjab',
        'map_embed' => '',
        'geo' => ['lat' => '', 'lng' => ''],
        'logo' => '',
        'social' => [
            'instagram' => 'https://www.instagram.com/paramfashionacademy/',
            'instagram2' => 'https://www.instagram.com/punjabi_suit_handwork/',
            'facebook' => '', 'youtube' => '',
        ],
        'announcement' => 'Admissions open · New batches starting',
        'seo' => [
            'separator' => '|',
            'title_template' => '%title% %sep% %site%',
            'home_title_template' => '%site% %sep% %tagline%',
            'default_description' => 'Param Fashion Academy, Dera Bassi: hands-on suit cutting & stitching, hand embroidery and boutique courses taught inside Param Boutique. Certificate on completion.',
            'default_og_image' => 'certificate.jpg',
            'alternate_name' => 'Param Boutique',
            'areas_served' => 'Dera Bassi, Zirakpur, Lalru, Mubarakpur, Barwala, Mohali, Panchkula, Chandigarh',
            'price_range' => '₹₹',
            'ga4_id' => '', 'verify_google' => '', 'verify_bing' => '', 'verify_pinterest' => '',
            'robots_txt' => "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /data/\nDisallow: /app/",
            'head_code' => '',
            'discourage' => false,
        ],
        'faqs' => seed_faqs(),
    ]);

    store_put('pages', seed_pages($now));
    store_put('courses', seed_courses($now));
    store_put('posts', seed_posts());
    store_put('gallery', seed_gallery());
    store_put('enquiries', []);
    store_put('redirects', [
        ['id' => 'r1', 'from' => '/faq', 'to' => '/admissions', 'code' => 301],
        ['id' => 'r2', 'from' => '/home', 'to' => '/', 'code' => 301],
    ]);
    if (is_writable(UPLOADS)) foreach (glob(UPLOADS . '/*.jpg') ?: [] as $f) ensure_webp(basename($f));
}

function seed_faqs(): array {
    return [
        ['q' => 'Do I need any experience to join Param Fashion Academy?', 'a' => 'No. Most students start from zero. We begin with measurements, using the sewing machine safely and basic straight stitching, then move step by step to cutting and stitching full suits.'],
        ['q' => 'Which courses can I learn at the academy?', 'a' => 'You can learn suit cutting and stitching, hand embroidery and handwork, and boutique and fashion designing skills. You can join one course or combine them.'],
        ['q' => 'Will I get a certificate?', 'a' => 'Yes. Every student who completes the course receives a Param Fashion Academy certificate, presented at the studio.'],
        ['q' => 'What are the fees and course duration?', 'a' => 'Fees and duration depend on the course and how many classes you can attend each week. Call or WhatsApp 76964 68617 and we will share the current fees and batch timings.'],
        ['q' => 'Are there morning and evening batches?', 'a' => 'We run batches at different times of the day so that students, homemakers and working women can join. Ask us for the timings available this month.'],
        ['q' => 'Where is the academy located?', 'a' => 'We are on the 2nd floor, Tehsil Road, near the Bus Stand and Ashoka Hospital in Dera Bassi, Punjab. Students also come from Zirakpur, Lalru, Mubarakpur and nearby villages.'],
        ['q' => 'Do I need to bring my own sewing machine and fabric?', 'a' => 'You learn on the machines at the academy. We will tell you which basic tools to bring, such as a measuring tape, scissors and practice fabric, when you join.'],
        ['q' => 'Can I start my own boutique after the course?', 'a' => 'Many students learn so they can stitch from home or start a small boutique. Because classes run inside Param Boutique, you also see how orders, fittings and customers are handled.'],
    ];
}

function seed_pages(string $now): array {
    $p = [];
    $p['home'] = [
        'path' => '/', 'title' => 'Home', 'image' => 'certificate.jpg', 'updated' => $now,
        'heading' => 'Learn suit cutting, stitching & handwork from a working boutique',
        'intro' => 'Param Fashion Academy is a hands-on fashion designing and tailoring academy in Dera Bassi. You learn inside Param Boutique, on real suits and next to real customer orders, and finish with a certificate.',
        'body' => <<<'HTML'
<h2>Fashion designing course in Dera Bassi, taught the practical way</h2>
<p>Most people who want to learn stitching don't need a long theory lecture. They want to sit at a machine, cut their first kurta and see it come together. That is how classes work at <strong>Param Fashion Academy</strong>. From the first week you measure, mark, cut and stitch on real fabric, guided by the same team that runs <a href="/boutique">Param Boutique</a>.</p>
<p>Because the academy sits inside a busy boutique on Tehsil Road, students see the full trade every day: customers coming in for fittings, fabric being cut on the table, necklines being finished and handwork being added to dupattas. That is the difference between learning a skill and learning a business.</p>
<h3>Who our courses are for</h3>
<ul>
<li><strong>Beginners</strong> who have never used a sewing machine</li>
<li><strong>Homemakers</strong> who want to stitch suits for family or earn from home</li>
<li><strong>Students</strong> after 10th or 12th who are interested in a fashion career</li>
<li><strong>Women planning a boutique</strong> who want practical training before they start</li>
</ul>
<h3>What you can learn</h3>
<p>Our main course teaches suit cutting and stitching, from measurements to the final fitting. You can add hand embroidery and handwork, or go further with our boutique and fashion designing course, which covers design, fabric and working with customers. Classes are taught in Punjabi and Hindi, in small batches, with morning, afternoon and evening timings. That practical, step-by-step approach is what makes our fashion designing course in Dera Bassi different from a theory class.</p>
<p>Explore our <a href="/courses">courses</a>, read about the <a href="/admissions">admission process</a>, or simply call us. We are happy to answer questions in Punjabi, Hindi or English.</p>
HTML,
        'seo' => ['title' => 'Fashion Designing Course in Dera Bassi | Param Fashion Academy', 'description' => 'Hands-on fashion designing course in Dera Bassi: suit cutting, stitching, hand embroidery and boutique skills at Param Fashion Academy. Certificate given.', 'focus' => 'fashion designing course in Dera Bassi'],
    ];
    $p['about'] = [
        'path' => '/about', 'title' => 'About Us', 'image' => 'students.jpg', 'updated' => $now,
        'heading' => 'About Param Fashion Academy',
        'intro' => 'Param Fashion Academy is a practical stitching and fashion academy in Dera Bassi, run alongside Param Boutique. We teach the skills behind the Punjabi suit: measuring, cutting, stitching, finishing and handwork.',
        'body' => <<<'HTML'
<h2>A boutique that teaches, not a classroom that talks</h2>
<p><strong>Param Fashion Academy</strong> grew out of Param Boutique on Tehsil Road, Dera Bassi. The boutique stitches suits, kurtis and designer outfits for customers across the area, and the academy shares the same floor. When you learn here, you learn the methods the boutique uses on real orders every day.</p>
<p>That practical setting is our biggest strength. Students watch fittings and alterations, see how fabric is chosen and cut, and learn why one neckline sits well and another doesn't. Questions get answered with a garment in hand, not just a diagram on a board.</p>
<h2>What Param Fashion Academy believes</h2>
<ul>
<li><strong>Everyone can learn.</strong> Most of our students start without any sewing experience.</li>
<li><strong>Practice beats theory.</strong> You work on real fabric from the first classes and build up to complete suits.</li>
<li><strong>Skills should earn.</strong> We teach in a way that helps you stitch for your family, take orders from home or start a boutique.</li>
<li><strong>Small batches, personal attention.</strong> Teachers check your work at every step and correct it with you.</li>
</ul>
<h2>Our students</h2>
<p>Our students include school and college girls, homemakers and women returning to work. They come from Dera Bassi and nearby towns such as Zirakpur, Lalru and Mubarakpur. Every batch ends with a certificate ceremony at the studio, and many students share their finished work on our Instagram page <a href="https://www.instagram.com/paramfashionacademy/" target="_blank" rel="noopener">@paramfashionacademy</a>.</p>
<h2>Visit us</h2>
<p>The best way to know us is to visit. Come to the 2nd floor, Tehsil Road, near the Bus Stand and Ashoka Hospital, see the studio and talk to the team. Or <a href="/contact">send an enquiry</a> and we will call you back.</p>
HTML,
        'seo' => ['title' => 'About Param Fashion Academy & Param Boutique, Dera Bassi', 'description' => 'Param Fashion Academy is a practical stitching and fashion academy in Dera Bassi run alongside Param Boutique. Learn on real suits with personal attention.', 'focus' => 'Param Fashion Academy'],
    ];
    $p['courses'] = [
        'path' => '/courses', 'title' => 'Courses', 'image' => 'cutting.jpg', 'updated' => $now,
        'heading' => 'Tailoring courses in Dera Bassi',
        'intro' => 'Choose from practical tailoring courses in Dera Bassi: suit cutting and stitching, hand embroidery and handwork, and boutique and fashion designing. Every course ends with a certificate.',
        'body' => <<<'HTML'
<h2>How our tailoring courses in Dera Bassi work</h2>
<p>All courses at Param Fashion Academy are taught on the boutique floor in small batches. You practise on real fabric, and a teacher checks your measurements, cutting and stitching at each stage. You can join one course or combine them, for example suit stitching with hand embroidery.</p>
<h3>Which course should you start with?</h3>
<p>Not sure where to begin? If you have never stitched before, start with the <a href="/courses/suit-stitching-course">suit cutting and stitching course</a>. It builds the foundation every other skill depends on: measurements, cutting and clean machine work. If you love calm, detailed work with your hands, add the <a href="/courses/hand-embroidery-course">hand embroidery course</a>. If you already stitch and want to design or open a boutique, the <a href="/courses/boutique-fashion-designing-course">boutique and fashion designing course</a> is the next step.</p>
<h3>Fees, duration and timings</h3>
<p>Fees and duration depend on the course and the number of classes per week you can attend. Many students study alongside school, college or housework, so we keep timings flexible. <a href="/contact">Contact us</a> for the current batch timings and fees, or visit the studio on Tehsil Road to see a class before you decide. Students come to us from Dera Bassi, Zirakpur, Lalru, Mubarakpur and nearby villages. Every course ends with a Param Fashion Academy certificate, presented at the studio in front of your classmates and teachers.</p>
HTML,
        'seo' => ['title' => 'Tailoring Courses in Dera Bassi | Param Fashion Academy', 'description' => 'Tailoring courses in Dera Bassi at Param Fashion Academy: suit cutting & stitching, hand embroidery and boutique training on real fabric. Certificate given.', 'focus' => 'tailoring courses in Dera Bassi'],
    ];
    $p['boutique'] = [
        'path' => '/boutique', 'title' => 'Param Boutique', 'image' => 'boutique.jpg', 'updated' => $now,
        'heading' => 'Param Boutique, Dera Bassi',
        'intro' => 'Param Boutique stitches Punjabi suits, kurtis and designer outfits to your measurements, with hand embroidery and handwork finishing. It is also the working studio where our academy students learn.',
        'body' => <<<'HTML'
<h2>Custom suits from a boutique in Dera Bassi</h2>
<p><strong>Param Boutique</strong> is a ladies' boutique in Dera Bassi for women who want suits that fit properly and look finished. Bring your own fabric or choose from what we have in the shop, tell us the style you like, and we will take your measurements and stitch it for you.</p>
<h2>What we make</h2>
<ul>
<li><strong>Punjabi suits</strong> with salwar, pajami or plazo</li>
<li><strong>Kurtis</strong> for daily wear and office wear</li>
<li><strong>Designer and party-wear suits</strong> with embroidered necklines and sleeves</li>
<li><strong>Hand embroidery and handwork</strong> on suits and dupattas, from simple borders to heavy work</li>
<li><strong>Alterations and fittings</strong> for suits you already own</li>
</ul>
<h2>How an order works</h2>
<p>Bring your fabric or choose one with us, show us a photo or describe the style, and we take your measurements. We agree the design, price and delivery date before we start. For most suits we call you for a fitting, so small changes can be made before the final finishing.</p>
<h2>Handwork by our team</h2>
<p>Our handwork is also shared on <a href="https://www.instagram.com/punjabi_suit_handwork/" target="_blank" rel="noopener">@punjabi_suit_handwork</a>. If you want a particular design, show us a photo and we will tell you what is possible on your fabric.</p>
<h2>Visit the boutique</h2>
<p>We are on the 2nd floor, Tehsil Road, near the Bus Stand and Ashoka Hospital, Dera Bassi. Call or WhatsApp <a href="tel:+917696468617">76964 68617</a> before you come so we can make time for your fitting. Want to learn to stitch like this yourself? See our <a href="/courses">courses</a>.</p>
HTML,
        'seo' => ['title' => 'Param Boutique – Ladies Boutique in Dera Bassi for Suits', 'description' => 'Param Boutique is a ladies boutique in Dera Bassi for custom Punjabi suits, kurtis, designer outfits, hand embroidery and alterations. Call 76964 68617.', 'focus' => 'boutique in Dera Bassi'],
    ];
    $p['gallery'] = [
        'path' => '/gallery', 'title' => 'Gallery', 'image' => 'students.jpg', 'updated' => $now,
        'heading' => 'Param Fashion Academy photos',
        'intro' => 'Param Fashion Academy photos from our studio in Dera Bassi: students at work, certificate days, hand embroidery and finished suits from Param Boutique.',
        'body' => '<h2>More Param Fashion Academy photos and reels</h2><p>Every photo here is from a real class or a real customer order. You can see students practising at the machine, hand embroidery on the frame, fittings in the boutique and our certificate days. Tap a photo to watch the full reel and see the work step by step, from cutting the fabric to the finished suit. See more of our everyday work on <a href="https://www.instagram.com/paramfashionacademy/" target="_blank" rel="noopener">Instagram</a>, or <a href="/courses">explore our courses</a>.</p>',
        'seo' => ['title' => 'Param Fashion Academy Photos – Students & Boutique Work', 'description' => 'Param Fashion Academy photos from Dera Bassi: stitching classes, certificate days, hand embroidery and finished suits from Param Boutique.', 'focus' => 'Param Fashion Academy photos'],
    ];
    $p['admissions'] = [
        'path' => '/admissions', 'title' => 'Admissions', 'image' => 'certificate.jpg', 'updated' => $now,
        'heading' => 'Admissions & FAQs',
        'intro' => 'Tailoring course admission at Param Fashion Academy is simple: call or message us, visit the studio, choose your course and batch, and start learning. Here is everything you need to know.',
        'body' => <<<'HTML'
<h2>How to take tailoring course admission</h2>
<ol>
<li><strong>Call or WhatsApp us</strong> on 76964 68617 or 62848 04402, or <a href="/contact">send an enquiry</a>.</li>
<li><strong>Visit the studio</strong> on Tehsil Road, Dera Bassi, see the classes and meet the team.</li>
<li><strong>Choose your course and batch</strong> that fits your day.</li>
<li><strong>Start learning</strong> and receive your certificate when you complete the course.</li>
</ol>
<h2>Who can join</h2>
<p>Anyone who wants to learn. There is no minimum education needed for our stitching and tailoring course admission. Beginners, homemakers, students and women planning their own boutique all learn together, at their own pace.</p>
<h2>What to bring</h2>
<p>When you join we will tell you which basic tools you need, usually a measuring tape, a good pair of fabric scissors, chalk and some practice fabric. Machines are available at the academy.</p>
<h2>Batches and timings</h2>
<p>We run morning, afternoon and evening batches so that school and college students, homemakers and working women can all fit classes into their day. Batch sizes are kept small so that every student gets attention at the machine. If you miss a class, just talk to your teacher and we will help you catch up on what you missed.</p>
<h2>Certificate</h2>
<p>When you complete your course you receive a Param Fashion Academy certificate, presented at the studio. Many students share their certificate day on Instagram with their families and friends.</p>
HTML,
        'seo' => ['title' => 'Tailoring Course Admission & FAQs | Param Fashion Academy', 'description' => 'Tailoring course admission at Param Fashion Academy, Dera Bassi: how to join, who can join, what to bring, batches, fees and certificate.', 'focus' => 'tailoring course admission'],
    ];
    $p['blog'] = [
        'path' => '/blog', 'title' => 'Blog', 'image' => 'embroidery.jpg', 'updated' => $now,
        'heading' => 'Sewing and tailoring tips',
        'intro' => 'Practical sewing and tailoring tips from Param Fashion Academy: measurements, stitching, hand embroidery and building a career in fashion.',
        'body' => '<h2>Sewing and tailoring tips from a working boutique</h2><p>Our teachers stitch for customers every day at Param Boutique. These articles share what we teach in class: how to measure correctly, which stitches to learn first, and how students turn their skills into income. We add new articles regularly, so check back for more ideas on suits, fabrics, necklines, embroidery and running a small boutique from home or a shop. Want to learn with a teacher beside you? See our <a href="/courses">courses</a>.</p>',
        'seo' => ['title' => 'Sewing and Tailoring Tips Blog | Param Fashion Academy', 'description' => 'Sewing and tailoring tips from Param Fashion Academy, Dera Bassi: how to take suit measurements, hand embroidery stitches, choosing classes and career options.', 'focus' => 'sewing and tailoring tips'],
    ];
    $p['contact'] = [
        'path' => '/contact', 'title' => 'Contact', 'image' => 'boutique.jpg', 'updated' => $now,
        'heading' => 'Contact Param Fashion Academy',
        'intro' => 'Contact Param Fashion Academy by call, WhatsApp or a visit to our studio in Dera Bassi. Send an enquiry and our team will call you back with course details, fees and batch timings.',
        'body' => '<h2>Best ways to contact Param Fashion Academy</h2><p>The quickest way is a call or WhatsApp message. You can also fill the enquiry form and we will call you back. If you want to see the classes, visit us on the 2nd floor, Tehsil Road, near the Bus Stand and Ashoka Hospital. For boutique orders, please call before coming so we can make time for your measurements.</p>',
        'seo' => ['title' => 'Contact Param Fashion Academy, Dera Bassi | 76964 68617', 'description' => 'Contact Param Fashion Academy, Tehsil Road, Dera Bassi. Call or WhatsApp 76964 68617 or 62848 04402, or send an admission enquiry online.', 'focus' => 'contact Param Fashion Academy'],
    ];
    $p['privacy'] = [
        'path' => '/privacy-policy', 'title' => 'Privacy Policy', 'image' => '', 'updated' => $now,
        'heading' => 'Privacy policy',
        'intro' => 'How Param Fashion Academy collects and uses the information you share on this website.',
        'body' => <<<'HTML'
<h2>Information we collect</h2>
<p>When you send an enquiry we collect your name, phone number, the course you are interested in, your preferred timing and any message you write. We use this only to contact you about our courses and boutique services.</p>
<h2>How we use it</h2>
<p>We do not sell or share your details with anyone. Only the academy team can see enquiries. You can ask us to delete your details at any time by calling or messaging us.</p>
<h2>Cookies and analytics</h2>
<p>This website may use basic analytics to understand how many people visit and which pages are useful. These tools may set cookies in your browser.</p>
<h2>Contact</h2>
<p>For any privacy question, contact us on 76964 68617 or visit us at Tehsil Road, Dera Bassi.</p>
HTML,
        'seo' => ['title' => 'Privacy Policy | Param Fashion Academy', 'description' => 'Privacy policy of Param Fashion Academy, Dera Bassi: what information we collect through enquiries, how we use it and how to ask us to delete it.', 'focus' => '', 'noindex' => true],
    ];
    return $p;
}

function seed_courses(string $now): array {
    return [
        [
            'id' => 'c1', 'order' => 1, 'status' => 'published', 'updated' => $now,
            'slug' => 'suit-stitching-course', 'title' => 'Suit Cutting & Stitching Course', 'image' => 'cutting.jpg',
            'summary' => 'Our main suit stitching course. Learn to take measurements, draft, cut and stitch a complete Punjabi suit, from kurta to salwar, and finish it to boutique standard.',
            'level' => 'Beginner to advanced', 'duration' => '', 'fee' => '', 'mode' => 'Classroom, on the boutique floor',
            'learn' => "Taking body measurements correctly\nDrafting patterns for kurta, salwar and pajami\nCutting fabric with minimum waste\nUsing and maintaining the sewing machine\nStitching necklines, sleeves, plackets and side slits\nFinishing, hemming and pressing\nFitting and alterations on real garments",
            'body' => <<<'HTML'
<h2>What is the suit stitching course?</h2>
<p>This is the core course at Param Fashion Academy and the right place to start if you want to stitch Punjabi suits yourself. It takes you from "I have never used a machine" to stitching a full suit that fits, step by step, on real fabric.</p>
<h2>How the course is taught</h2>
<p>You learn on the boutique floor, not in an empty classroom. First you practise straight lines and seams until your stitching is steady. Then you learn to take measurements, draft a pattern and cut your first kurta. After that you move to salwar and pajami, different necklines and sleeve styles, and finally to finishing and fitting.</p>
<p>A teacher checks your work at every stage. If a measurement is off or a seam is uneven, you fix it with them, so the habit becomes right from the start.</p>
<h3>Why learn suit stitching at a boutique?</h3>
<ul>
<li>You see real customer fittings and learn how to correct a garment that doesn't fit</li>
<li>You learn the finishing that makes a suit look professionally made</li>
<li>You understand how orders are taken, priced and delivered</li>
</ul>
<h2>Who this suit stitching course is for</h2>
<p>It suits complete beginners, homemakers who want to stitch for the family, and students thinking about a career in fashion. Classes are taught in Punjabi and Hindi, at a pace that lets you master each step before moving on.</p>
<h2>After the course</h2>
<p>You will be able to stitch suits for yourself and your family, take small orders from home, or continue to our <a href="/courses/hand-embroidery-course">hand embroidery course</a> and <a href="/courses/boutique-fashion-designing-course">boutique course</a>. Every student who completes the course receives a certificate.</p>
HTML,
            'faqs' => [
                ['q' => 'Can a complete beginner join the suit stitching course?', 'a' => 'Yes. The course starts with machine basics and straight stitching before moving to measurements and cutting.'],
                ['q' => 'Will I stitch a full suit during the course?', 'a' => 'Yes. Students stitch complete suits on real fabric, including kurta and salwar or pajami.'],
            ],
            'seo' => ['title' => 'Suit Stitching Course in Dera Bassi | Cutting & Tailoring', 'description' => 'Suit stitching course at Param Fashion Academy, Dera Bassi. Learn measurements, cutting and stitching of Punjabi suits on real fabric. Certificate given.', 'focus' => 'suit stitching course'],
        ],
        [
            'id' => 'c2', 'order' => 2, 'status' => 'published', 'updated' => $now,
            'slug' => 'hand-embroidery-course', 'title' => 'Hand Embroidery & Handwork Course', 'image' => 'embroidery.jpg',
            'summary' => 'Learn the hand embroidery and handwork that make Punjabi suits and dupattas special: basic stitches, thread and bead work, lace, borders and finishing, taught by our boutique handwork team.',
            'level' => 'Beginner to intermediate', 'duration' => '', 'fee' => '', 'mode' => 'Classroom, on the boutique floor',
            'learn' => "Using the embroidery frame (adda / hoop)\nBasic hand stitches: running, back, chain, satin, stem\nTransferring designs onto fabric\nThread, bead and sequin work\nLace, latkan and border finishing\nNeckline and sleeve handwork on suits\nHandwork on dupattas",
            'body' => <<<'HTML'
<h2>Learn hand embroidery the way our boutique does it</h2>
<p>Handwork is what turns a plain suit into something people ask about. In this hand embroidery course you learn the same stitches and finishes our team uses on customer suits, many of which you can see on <a href="https://www.instagram.com/punjabi_suit_handwork/" target="_blank" rel="noopener">@punjabi_suit_handwork</a>.</p>
<h2>What you practise in the hand embroidery course</h2>
<p>You start with the embroidery frame and the basic hand embroidery stitches, practising each one on sample fabric until it is neat and even. Then you learn to transfer a design onto fabric, combine stitches, and add threads, beads and sequins. Later you work on real pieces: necklines, sleeves, borders and dupattas.</p>
<h3>Good for</h3>
<ul>
<li>Women who want to add value to suits they already stitch</li>
<li>Anyone who enjoys detailed, calm work with their hands</li>
<li>Future boutique owners who want to offer handwork to customers</li>
</ul>
<h2>How long does it take to learn?</h2>
<p>Basic stitches can be learned in a few classes, but neat, even handwork comes with practice. Students who practise at home between classes improve fastest. Your teacher will give you small pieces to finish at home and check them with you in the next class, so mistakes are corrected early.</p>
<h2>Combine with stitching</h2>
<p>Hand embroidery pairs well with our <a href="/courses/suit-stitching-course">suit stitching course</a>. Together they let you make a complete designer suit, from cutting to the final handwork. Read our guide to <a href="/blog/hand-embroidery-stitches-for-beginners">hand embroidery stitches for beginners</a> to get a feel for the basics.</p>
HTML,
            'faqs' => [
                ['q' => 'Do I need to know stitching before the hand embroidery course?', 'a' => 'No. Hand embroidery is done by hand, so you can join without machine stitching experience.'],
                ['q' => 'Will I work on real suits?', 'a' => 'Yes. After practising stitches on samples, students work on necklines, sleeves, borders and dupattas.'],
            ],
            'seo' => ['title' => 'Hand Embroidery Course in Dera Bassi | Handwork Classes', 'description' => 'Hand embroidery course in Dera Bassi: learn hand stitches, thread, bead and lace work on suits and dupattas from the Param Boutique handwork team.', 'focus' => 'hand embroidery course'],
        ],
        [
            'id' => 'c3', 'order' => 3, 'status' => 'published', 'updated' => $now,
            'slug' => 'boutique-fashion-designing-course', 'title' => 'Boutique & Fashion Designing Course', 'image' => 'boutique.jpg',
            'summary' => 'A practical boutique course for women who want to design suits and run their own boutique: design ideas, fabric and colour, working to customer measurements, and handling orders.',
            'level' => 'After basic stitching', 'duration' => '', 'fee' => '', 'mode' => 'Classroom, on the boutique floor',
            'learn' => "Designing necklines, sleeves and suit styles\nChoosing fabric, colour and trims\nWorking from a customer's photo or idea\nTaking orders and measurements from customers\nPlanning fittings and delivery dates\nPricing your work\nSetting up a small boutique at home or in a shop",
            'body' => <<<'HTML'
<h2>A boutique course taught inside a real boutique</h2>
<p>Stitching well is the first step. Running a boutique also means helping customers choose a design, suggesting the right fabric, taking accurate measurements and delivering on time. This boutique course teaches those skills where they actually happen, inside Param Boutique.</p>
<h2>Design and fabric</h2>
<p>You learn how to design necklines, sleeves and full suit styles, how to match fabric, colour and trims, and how to turn a customer's photo or idea into a garment that suits them.</p>
<h2>Running orders</h2>
<p>You see how orders are taken, how measurements are recorded, how fittings are planned and how work is priced. This is the part most courses skip, and it is often what decides whether a small boutique succeeds.</p>
<h2>Why take a boutique course before opening a boutique?</h2>
<p>Many new boutiques struggle not because of stitching, but because of the business side: unclear prices, late deliveries and unhappy fittings. Learning these things inside a working boutique saves you from expensive mistakes and helps you win repeat customers and good reviews from the very start, even in a small town market.</p>
<h3>Best for</h3>
<ul>
<li>Students who have finished the <a href="/courses/suit-stitching-course">suit stitching course</a> or already stitch well</li>
<li>Women planning to start a boutique from home or in a shop</li>
<li>Anyone who wants to move from stitching to designing</li>
</ul>
<p>Read about <a href="/blog/career-after-tailoring-course">career options after a tailoring course</a> to see where this can lead.</p>
HTML,
            'faqs' => [
                ['q' => 'Do I need to know stitching before the boutique course?', 'a' => 'Basic stitching helps. If you are a beginner, we suggest starting with the suit stitching course or combining both.'],
                ['q' => 'Will this help me open my own boutique?', 'a' => 'Yes. The course covers designing, working with customers, taking orders and pricing, the practical side of running a boutique.'],
            ],
            'seo' => ['title' => 'Boutique Course in Dera Bassi | Param Fashion Academy', 'description' => 'Boutique course in Dera Bassi: learn suit designing, fabric selection, customer measurements, order handling and pricing inside a working boutique.', 'focus' => 'boutique course'],
        ],
    ];
}

function seed_gallery(): array {
    $g = [
        ['certificate', 'Certificate day', 'A student receiving her Param Fashion Academy certificate with the team in Dera Bassi', 'Students', 'https://www.instagram.com/punjabi_suit_handwork/reel/DdWVFd_PKdq/'],
        ['stitching', 'Stitching at the machine', 'Param Boutique team member stitching a garment at the sewing machine', 'Stitching', 'https://www.instagram.com/paramfashionacademy/reel/Df9mziUywFT/'],
        ['boutique', 'New suits at Param Boutique', 'Designer embroidered suit with shelves of fabric at Param Boutique, Dera Bassi', 'Boutique', 'https://www.instagram.com/paramfashionacademy/reel/DfcGCgjSUyh/'],
        ['embroidery', 'Hand embroidery on the frame', 'Hand embroidery being done on an embroidery frame at Param Fashion Academy', 'Handwork', 'https://www.instagram.com/paramfashionacademy/reel/DfRyN1syuEE/'],
        ['students', 'Our students', 'Group of students at Param Fashion Academy studio in Dera Bassi', 'Students', 'https://www.instagram.com/paramfashionacademy/reel/DfcKrODy9H5/'],
        ['cutting', 'Cutting the fabric', 'Fabric being measured and cut on the cutting table at Param Boutique', 'Stitching', 'https://www.instagram.com/paramfashionacademy/reel/Df9mziUywFT/'],
        ['chikankari', 'Handwork on a suit', 'Handwork being done on a green suit at Param Fashion Academy', 'Handwork', 'https://www.instagram.com/paramfashionacademy/reel/DfPDGkeyiY-/'],
        ['fitting', 'Customer fitting', 'Customer fitting for a black embroidered suit at Param Boutique', 'Boutique', 'https://www.instagram.com/paramfashionacademy/reel/Df9mziUywFT/'],
        ['dupatta', 'Dupatta finishing', 'Finishing a red dupatta at Param Fashion Academy', 'Handwork', 'https://www.instagram.com/paramfashionacademy/reel/DfXPXMQSGvz/'],
        ['black-suit', 'Black embroidered suit', 'Black suit with colourful hand embroidery at Param Boutique', 'Boutique', 'https://www.instagram.com/paramfashionacademy/reel/Df9mziUywFT/'],
        ['pink-suit', 'Rani pink suit', 'Rani pink suit with embroidered sleeves stitched at Param Boutique', 'Boutique', 'https://www.instagram.com/paramfashionacademy/reel/DgEnkrOSN3N/'],
        ['mehndi', 'Mehndi day', 'Students showing mehndi at Param Fashion Academy', 'Students', 'https://www.instagram.com/paramfashionacademy/reel/DfujYKYSduy/'],
        ['look', 'Velvet suit look', 'Black velvet suit with beaded neckline', 'Boutique', 'https://www.instagram.com/paramfashionacademy/reel/DgCkb8PyBrO/'],
    ];
    $out = [];
    foreach ($g as $i => [$f, $cap, $alt, $cat, $link]) $out[] = ['id' => 'g' . ($i + 1), 'order' => $i + 1, 'image' => $f . '.jpg', 'caption' => $cap, 'alt' => $alt, 'category' => $cat, 'link' => $link];
    return $out;
}

function seed_posts(): array {
    return [
        [
            'id' => 'p1', 'status' => 'published', 'date' => '2026-11-10T10:00:00+05:30', 'updated' => '2026-11-10T10:00:00+05:30',
            'slug' => 'measurements-for-punjabi-suit', 'title' => 'How to Take Measurements for a Punjabi Suit (Step by Step)', 'image' => 'fitting.jpg',
            'excerpt' => 'Correct measurements are the secret to a suit that fits. Here is the exact order our boutique uses to take measurements for a Punjabi suit, with tips to avoid common mistakes.',
            'body' => <<<'HTML'
<p>A suit can have beautiful fabric and perfect stitching and still look wrong if the measurements are off. At Param Boutique we take hundreds of measurements every month, and it is the first thing we teach in our <a href="/courses/suit-stitching-course">suit stitching course</a>. Here is how to take measurements for a Punjabi suit the way we do.</p>
<h2>Before you start</h2>
<ul>
<li>Use a soft cloth measuring tape, not a metal one.</li>
<li>Ask the person to stand straight, relaxed, wearing thin, well-fitting clothes.</li>
<li>Keep the tape snug but not tight. You should be able to slide one finger under it.</li>
<li>Write every number down immediately, in the same order every time.</li>
</ul>
<h2>Kurta measurements for a Punjabi suit</h2>
<h3>1. Length</h3>
<p>Measure from the highest point of the shoulder, next to the neck, straight down to where the kurta should end. Ask the person where they like their kurta to fall: hip, knee or below.</p>
<h3>2. Shoulder</h3>
<p>Measure across the back from the edge of one shoulder bone to the other.</p>
<h3>3. Chest</h3>
<p>Wrap the tape around the fullest part of the chest, keeping it level at the back. This is the most important measurement for fit, so take it twice.</p>
<h3>4. Waist and hip</h3>
<p>Measure the natural waist (the narrowest part) and then the fullest part of the hips. For a straight kurta the hip measurement decides how the kurta falls.</p>
<h3>5. Armhole</h3>
<p>Measure around the arm at the shoulder joint. A tight armhole is the most common complaint in a new suit, so do not pull the tape tight here.</p>
<h3>6. Sleeve length and sleeve round</h3>
<p>Measure from the shoulder edge down to where the sleeve should end, then measure around the arm at that point.</p>
<h3>7. Neck depth</h3>
<p>Measure the front and back neck depth from the shoulder point. Agree on the neckline style first, because a round neck and a V-neck need different depths.</p>
<h2>Salwar and pajami measurements</h2>
<ul>
<li><strong>Length:</strong> from the waist to the ankle, or to where the person likes it to end.</li>
<li><strong>Waist / hip:</strong> needed for pajami and plazo, less so for a gathered salwar.</li>
<li><strong>Thigh and knee:</strong> for a fitted pajami.</li>
<li><strong>Bottom (mohri):</strong> the width at the ankle opening.</li>
</ul>
<h2>Adding ease: the step beginners forget</h2>
<p>Body measurements are not the same as garment measurements. A kurta cut exactly to the chest measurement will be too tight to sit or move in. When you draft the pattern you add "ease", extra room, usually more at the chest and hip and less at the shoulder. How much depends on the style: a fitted party suit needs less ease than a loose daily kurta. This is why we always ask customers how they like their suit to fit before cutting. Good measurements for a Punjabi suit always come with notes about the person's preferences.</p>
<h2>Recording measurements properly</h2>
<p>Keep a measurement book or a card for every person, with the date. Write the numbers in the same order each time, along with notes such as "likes loose fitting", "short sleeves" or "deep back neck". Bodies change, so measure again if the last record is more than a few months old. In a boutique, this habit saves time and prevents mistakes when the same customer comes back.</p>
<h2>Common mistakes to avoid</h2>
<ul>
<li>Measuring over a thick sweater or jacket</li>
<li>Letting the tape slope down at the back when measuring chest and hip</li>
<li>Forgetting to add ease (extra room) when drafting the pattern</li>
<li>Not writing down the person's preferences: fitting, loose, length</li>
</ul>
<h2>Practise with a teacher</h2>
<p>Measurements become easy after you have taken them on many different body types and seen how the finished suit fits. That is exactly what students do at Param Fashion Academy, working next to real customer fittings. <a href="/contact">Ask us</a> about the next batch.</p>
HTML,
            'seo' => ['title' => 'How to Take Measurements for a Punjabi Suit – Step by Step', 'description' => 'How to take measurements for a Punjabi suit: kurta length, chest, armhole, sleeves, neck and salwar, with tips from Param Boutique to avoid mistakes.', 'focus' => 'measurements for a Punjabi suit'],
        ],
        [
            'id' => 'p2', 'status' => 'published', 'date' => '2026-11-18T10:00:00+05:30', 'updated' => '2026-11-18T10:00:00+05:30',
            'slug' => 'hand-embroidery-stitches-for-beginners', 'title' => '7 Hand Embroidery Stitches for Beginners', 'image' => 'embroidery.jpg',
            'excerpt' => 'New to handwork? These seven hand embroidery stitches are the foundation of almost every design you see on Punjabi suits and dupattas.',
            'body' => <<<'HTML'
<p>Every beautiful neckline or dupatta border is made from a handful of simple stitches, repeated and combined. If you learn these seven hand embroidery stitches well, you can start making real designs. They are the first things we practise in our <a href="/courses/hand-embroidery-course">hand embroidery course</a>.</p>
<h2>What you need</h2>
<ul>
<li>An embroidery frame (hoop or adda) to keep the fabric tight</li>
<li>Embroidery needles and stranded cotton or silk thread</li>
<li>Practice fabric such as cotton or casement</li>
<li>A fabric marker or tracing paper for designs</li>
</ul>
<h2>1. Running stitch</h2>
<p>The simplest stitch: in and out along a line, keeping each stitch and gap the same length. It is used for outlines and as a base for other stitches.</p>
<h2>2. Back stitch</h2>
<p>Creates a solid, continuous line. Each new stitch goes back to meet the end of the previous one. Great for lettering and fine outlines.</p>
<h2>3. Stem stitch</h2>
<p>A slightly twisted line, perfect for stems, curves and vines on floral designs.</p>
<h2>4. Chain stitch</h2>
<p>Loops linked together like a chain. It gives a bold, textured line and is common in traditional Indian handwork.</p>
<h2>5. Satin stitch</h2>
<p>Long, smooth stitches laid close together to fill a shape such as a petal or leaf. The key is keeping the edges neat and the stitches parallel.</p>
<h2>6. French knot</h2>
<p>A small raised knot, used for flower centres and dotted patterns. It takes practice to get every knot the same size.</p>
<h2>7. Lazy daisy</h2>
<p>A single chain loop held down with a small stitch. Five or six together make a quick, pretty flower.</p>
<h2>Tips for neat hand embroidery stitches</h2>
<ul>
<li>Keep the fabric tight in the frame at all times.</li>
<li>Use shorter lengths of thread so it doesn't knot or fray.</li>
<li>Practise each stitch on a sample before working on a suit.</li>
<li>Look at the back of your work. Neat work is neat on both sides.</li>
</ul>
<h2>Choosing thread and needles</h2>
<p>For most suit handwork, stranded cotton or silk thread works well. You can separate the strands: use two or three strands for fine outlines and all six for bold fills. Choose a needle with an eye big enough for the thread to pass smoothly, but not so thick that it leaves holes in delicate fabric such as georgette or chiffon. On thin fabrics, a backing layer helps the stitches stay flat.</p>
<h2>Combining stitches</h2>
<p>Most designs use two or three hand embroidery stitches together. A flower might have satin stitch petals, a French knot centre and a stem stitch stalk with lazy daisy leaves. A border might use chain stitch outlines filled with small running stitches. Once you can do each stitch neatly, try copying a simple design from a suit you like and work out which stitches it uses.</p>
<h2>How to practise</h2>
<p>Make a sampler: a piece of fabric where you practise each stitch in a row, then try curves and corners. Keep it and add to it as you learn more stitches. It becomes your reference when you plan a design. Practise for twenty or thirty minutes a day rather than for hours once a week. Your hands learn the rhythm faster with regular short sessions.</p>
<h2>Common beginner mistakes</h2>
<ul>
<li>Pulling the thread too tight, which puckers the fabric</li>
<li>Uneven stitch lengths in running and back stitch</li>
<li>Long jumps of thread at the back that catch and pull</li>
<li>Starting a big design before the basic stitches are steady</li>
</ul>
<h2>From stitches to designs</h2>
<p>Once these stitches feel easy, you can combine them with threads, beads, sequins and lace to create the handwork you see on <a href="https://www.instagram.com/punjabi_suit_handwork/" target="_blank" rel="noopener">our Instagram</a>. If you'd like to learn with a teacher correcting your work, see the <a href="/courses/hand-embroidery-course">hand embroidery course</a> at Param Fashion Academy.</p>
HTML,
            'seo' => ['title' => '7 Hand Embroidery Stitches for Beginners (with Tips)', 'description' => 'Learn 7 hand embroidery stitches for beginners: running, back, stem, chain, satin, French knot and lazy daisy, with tips for neat handwork on suits.', 'focus' => 'hand embroidery stitches'],
        ],
        [
            'id' => 'p3', 'status' => 'published', 'date' => '2026-11-25T10:00:00+05:30', 'updated' => '2026-11-25T10:00:00+05:30',
            'slug' => 'career-after-tailoring-course', 'title' => 'Career After a Tailoring Course: 6 Ways to Earn', 'image' => 'students.jpg',
            'excerpt' => 'Your career after a tailoring course can mean home-based income, your own boutique or work with designers. Here are six common paths and how to start.',
            'body' => <<<'HTML'
<p>Stitching is one of the few skills you can start earning from almost immediately, from home, with low investment. If you are wondering about your career after a tailoring course, here are the paths our students most often take.</p>
<h2>1. Stitching from home</h2>
<p>The most common start. Family, neighbours and friends always need suits stitched and altered. With good fitting and on-time delivery, word of mouth grows quickly. All you need is a machine, basic tools and a corner of your home.</p>
<h2>2. Alterations</h2>
<p>Alterations are steady, quick work: shortening, fitting, changing sleeves or necklines. Many people prefer a local tailor they trust for these small jobs.</p>
<h2>3. Hand embroidery and handwork</h2>
<p>Handwork adds value to every suit. Women who learn <a href="/courses/hand-embroidery-course">hand embroidery</a> often take handwork orders from boutiques as well as from customers directly.</p>
<h2>4. Opening your own boutique</h2>
<p>With experience, many students start a small boutique at home or in a shop. This needs more than stitching: designing, helping customers choose, taking orders and pricing. Our <a href="/courses/boutique-fashion-designing-course">boutique course</a> covers that side of the business.</p>
<h2>5. Working with boutiques and designers</h2>
<p>Established boutiques and designers are always looking for skilled people for cutting, stitching, finishing and handwork. A certificate and a portfolio of finished work help you get these jobs.</p>
<h2>6. Selling online</h2>
<p>Instagram and WhatsApp let you show your work to people far beyond your town. Clear photos and short reels of your stitching and handwork can bring orders from other cities.</p>
<h2>Building a portfolio</h2>
<p>Photograph every suit you stitch, in good daylight, from the front and with close-ups of the neckline and handwork. Keep these photos in one album on your phone and share them on Instagram or WhatsApp status. When a new customer asks what you can make, your portfolio answers for you. Ask happy customers if you can share a photo of them wearing the suit; real people sell better than flat lay photos.</p>
<h2>Pricing your work</h2>
<p>Find out what boutiques and tailors near you charge for similar work, then price fairly for your skill level. Charge separately for lining, piping, handwork and urgent delivery. Write the price and delivery date down when you take the order so there is no confusion later. Clear prices also make customers trust you and come back.</p>
<h2>Skills that help you earn more</h2>
<p>Whichever path you choose, a few skills make the biggest difference to your income. Accurate fitting brings customers back. Neat finishing lets you charge more. Knowing popular designs, such as current necklines and sleeve styles, helps you suggest ideas confidently. And reliability, delivering on the promised date, is what turns one customer into ten through word of mouth.</p>
<h2>How much can you earn?</h2>
<p>Income depends on your skill, speed, location and how many orders you take. Many women start with a few suits a week for family and neighbours and grow steadily as recommendations come in. Adding handwork, designer suits and alterations increases what you can charge per order. Be patient in the first months; a good reputation takes time to build but lasts. Many of the most successful women who build a career after a tailoring course started exactly this way, with a single machine at home and a handful of loyal customers.</p>
<h2>How to start your career after a tailoring course</h2>
<ul>
<li>Learn the basics properly: measurements, cutting and finishing.</li>
<li>Build a small portfolio of suits you have stitched.</li>
<li>Start with family and friends, then grow through recommendations.</li>
<li>Keep learning new designs and handwork.</li>
</ul>
<p>At Param Fashion Academy you learn inside a working boutique, so you see these paths up close. <a href="/admissions">See how admission works</a> or <a href="/contact">talk to us</a>.</p>
HTML,
            'seo' => ['title' => 'Career After a Tailoring Course: 6 Ways to Earn', 'description' => 'Your career after a tailoring course: stitching from home, alterations, handwork, your own boutique, working with designers and selling online.', 'focus' => 'career after a tailoring course'],
        ],
        [
            'id' => 'p4', 'status' => 'published', 'date' => '2026-12-02T10:00:00+05:30', 'updated' => '2026-12-02T10:00:00+05:30',
            'slug' => 'stitching-classes-in-dera-bassi', 'title' => 'Choosing Stitching Classes in Dera Bassi: What to Look For', 'image' => 'stitching.jpg',
            'excerpt' => 'Planning to join stitching classes in Dera Bassi or nearby? Here is a simple checklist to help you choose a place where you will actually learn.',
            'body' => <<<'HTML'
<p>If you are looking for stitching classes in Dera Bassi, Zirakpur, Lalru or nearby, you will find many options. The right choice can save you months. Here is what to check before you join anywhere, including us.</p>
<h2>1. How much hands-on practice will you get?</h2>
<p>Stitching is learned by doing. Ask how soon you will start cutting and stitching real garments, and how much class time is spent on the machine versus listening.</p>
<h2>2. Batch size and personal attention</h2>
<p>In a smaller batch, the teacher can check your measurements and seams and correct mistakes early. Ask how many students are in each batch.</p>
<h2>3. Who teaches?</h2>
<p>Teachers who stitch for customers every day know what makes a suit fit and look finished. That practical knowledge is hard to learn from books.</p>
<h2>4. What will you be able to make by the end?</h2>
<p>Ask for a clear list: kurta, salwar, pajami, necklines, sleeves, alterations. You should finish able to stitch complete suits on your own.</p>
<h2>5. Timings that fit your day</h2>
<p>Check whether morning, afternoon or evening batches are available, especially if you study or work.</p>
<h2>6. Certificate</h2>
<p>A certificate of completion is useful if you want to work with a boutique or show your training to customers.</p>
<h2>7. Visit before you decide</h2>
<p>Go and see a class. Is the place busy with real work? Are students actually stitching? Do the teachers explain patiently?</p>
<h2>Questions to ask before you join</h2>
<ul>
<li>How many classes per week, and how long is each class?</li>
<li>Can I change my batch timing if my schedule changes?</li>
<li>What tools and fabric do I need to buy?</li>
<li>What happens if I miss a class?</li>
<li>Can I see work done by past students?</li>
</ul>
<h2>Beginner or experienced: does it matter?</h2>
<p>A good class works for both. Beginners need patient teaching of the basics, while students who already stitch need help with fitting, finishing and new designs. Ask how the teachers handle students at different levels in the same batch. In small batches, teachers can give each student work that matches their level.</p>
<h2>Signs of a good stitching class</h2>
<ul>
<li>Students are working on machines, not only copying notes</li>
<li>Teachers walk around and check each student's work</li>
<li>Finished garments by students are on display</li>
<li>The syllabus moves from basics to complete suits in a clear order</li>
<li>Teachers explain in a language you are comfortable with</li>
</ul>
<h2>Red flags to watch for</h2>
<p>Be careful if a class promises you will master everything in a few days, if batches are so large that the teacher cannot reach every student, or if you never get to stitch a full garment. Also ask whether the fees cover practice material or whether you need to buy everything separately. A good academy will happily answer these questions before you pay anything, and will let you sit in on a class.</p>
<h2>Why location matters</h2>
<p>When you compare stitching classes in Dera Bassi, think about the daily journey as well as the fees. Stitching takes regular practice, so a place you can reach easily makes it far more likely you will keep going. For students from Dera Bassi, Mubarakpur, Lalru and Zirakpur, a studio close to the bus stand saves time and makes evening batches practical. Parents of younger students also feel more comfortable with a central, busy location.</p>
<h2>Stitching classes in Dera Bassi at Param Fashion Academy</h2>
<p>At Param Fashion Academy, classes run inside Param Boutique on Tehsil Road, Dera Bassi. You learn on real fabric in small batches, see customer fittings, and finish with a certificate. You are welcome to visit before joining. See our <a href="/courses">courses</a> or <a href="/contact">contact us</a> for batch timings.</p>
HTML,
            'seo' => ['title' => 'Stitching Classes in Dera Bassi: How to Choose the Right One', 'description' => 'Looking for stitching classes in Dera Bassi or Zirakpur? Use this checklist: practice time, batch size, teachers, syllabus, timings and certificate.', 'focus' => 'stitching classes in Dera Bassi'],
        ],
    ];
}
