<?php

/**
 * @file
 * Script to programmatically set up Apex Chronicle News Website in Drupal 11.
 */

use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\taxonomy\Entity\Term;
use Drupal\node\Entity\NodeType;
use Drupal\node\Entity\Node;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\field\Entity\FieldConfig;
use Drupal\file\Entity\File;

echo "Starting Apex Chronicle Drupal Site Setup...\n";

// 1. Enable Required Core Modules
$modules = ['taxonomy', 'image', 'datetime', 'field_ui', 'menu_ui', 'path', 'path_alias', 'views'];
\Drupal::service('module_installer')->install($modules);
echo "✓ Core modules verified and enabled.\n";

// Helper to add field if not exists
function ensure_field($entity_type, $bundle, $field_name, $type, $label, $storage_settings = [], $field_settings = []) {
  $field_storage = FieldStorageConfig::loadByName($entity_type, $field_name);
  if (!$field_storage) {
    $field_storage = FieldStorageConfig::create([
      'field_name' => $field_name,
      'entity_type' => $entity_type,
      'type' => $type,
      'settings' => $storage_settings,
    ]);
    $field_storage->save();
  }

  $field = FieldConfig::loadByName($entity_type, $bundle, $field_name);
  if (!$field) {
    $field = FieldConfig::create([
      'field_name' => $field_name,
      'entity_type' => $entity_type,
      'bundle' => $bundle,
      'label' => $label,
      'settings' => $field_settings,
    ]);
    $field->save();
  }
}

// 2. Create 'category' Taxonomy Vocabulary if not exists
$vocab = Vocabulary::load('category');
if (!$vocab) {
  $vocab = Vocabulary::create([
    'vid' => 'category',
    'name' => 'Category',
    'description' => 'News content categories (Technology, Regional, etc.)',
  ]);
  $vocab->save();
  echo "✓ Created taxonomy vocabulary 'category'.\n";
}

// Populate Categories
$categories = ['Technology', 'Regional', 'World', 'Business', 'Sports'];
$term_map = [];
foreach ($categories as $cat_name) {
  $existing = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties([
    'vid' => 'category',
    'name' => $cat_name,
  ]);
  if (!empty($existing)) {
    $term = reset($existing);
  } else {
    $term = Term::create([
      'vid' => 'category',
      'name' => $cat_name,
    ]);
    $term->save();
  }
  $term_map[$cat_name] = $term->id();
}
echo "✓ Populated taxonomy terms: " . implode(', ', array_keys($term_map)) . "\n";

// 3. Create 'news' Content Type
$node_type = NodeType::load('news');
if (!$node_type) {
  $node_type = NodeType::create([
    'type' => 'news',
    'name' => 'News Article',
    'description' => 'A single news article with title, image, date, description, and category.',
  ]);
  $node_type->save();
  echo "✓ Created content type 'news'.\n";
}
ensure_field('node', 'news', 'body', 'text_with_summary', 'Body');

// Add 'field_image' to 'news'
ensure_field('node', 'news', 'field_image', 'image', 'Featured Image');

// Add 'field_news_date' to 'news'
ensure_field('node', 'news', 'field_news_date', 'datetime', 'Publication Date', ['datetime_type' => 'date']);

// Add 'field_category' taxonomy reference to 'news'
ensure_field('node', 'news', 'field_category', 'entity_reference', 'Category', 
  ['target_type' => 'taxonomy_term'], 
  ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['category' => 'category']]]
);
echo "✓ Configured fields (field_image, field_news_date, field_category) for 'news'.\n";

// 4. Create 'page' Content Type if not exists & Add description/banner_image fields
$page_type = NodeType::load('page');
if (!$page_type) {
  $page_type = NodeType::create([
    'type' => 'page',
    'name' => 'Basic Page',
    'description' => 'Static basic pages like About Us, Contact, Careers.',
  ]);
  $page_type->save();
  echo "✓ Created content type 'page'.\n";
}
ensure_field('node', 'page', 'body', 'text_with_summary', 'Body');
ensure_field('node', 'page', 'field_description', 'text_long', 'Page Description');
ensure_field('node', 'page', 'field_banner_image', 'image', 'Banner Image');
echo "✓ Configured fields (field_description, field_banner_image) for 'page'.\n";

// Configure Form & View Displays for 'news' and 'page'
$form_display_news = \Drupal\Core\Entity\Entity\EntityFormDisplay::load('node.news.default');
if (!$form_display_news) {
  $form_display_news = \Drupal\Core\Entity\Entity\EntityFormDisplay::create([
    'targetEntityType' => 'node',
    'bundle' => 'news',
    'mode' => 'default',
    'status' => TRUE,
  ]);
}
$form_display_news->setComponent('field_category', ['type' => 'options_select', 'weight' => 0])
  ->setComponent('field_image', ['type' => 'image_image', 'weight' => 1])
  ->setComponent('field_news_date', ['type' => 'datetime_default', 'weight' => 2])
  ->setComponent('body', ['type' => 'text_textarea_with_summary', 'weight' => 3])
  ->save();

$view_display_news = \Drupal\Core\Entity\Entity\EntityViewDisplay::load('node.news.default');
if (!$view_display_news) {
  $view_display_news = \Drupal\Core\Entity\Entity\EntityViewDisplay::create([
    'targetEntityType' => 'node',
    'bundle' => 'news',
    'mode' => 'default',
    'status' => TRUE,
  ]);
}
$view_display_news->setComponent('field_category', ['label' => 'above', 'type' => 'entity_reference_label', 'weight' => 0])
  ->setComponent('field_image', ['label' => 'hidden', 'type' => 'image', 'weight' => 1])
  ->setComponent('field_news_date', ['label' => 'inline', 'type' => 'datetime_default', 'weight' => 2])
  ->setComponent('body', ['label' => 'hidden', 'type' => 'text_default', 'weight' => 3])
  ->save();

$form_display_page = \Drupal\Core\Entity\Entity\EntityFormDisplay::load('node.page.default');
if (!$form_display_page) {
  $form_display_page = \Drupal\Core\Entity\Entity\EntityFormDisplay::create([
    'targetEntityType' => 'node',
    'bundle' => 'page',
    'mode' => 'default',
    'status' => TRUE,
  ]);
}
$form_display_page->setComponent('field_description', ['type' => 'text_textarea', 'weight' => 0])
  ->setComponent('field_banner_image', ['type' => 'image_image', 'weight' => 1])
  ->setComponent('body', ['type' => 'text_textarea_with_summary', 'weight' => 2])
  ->save();

$view_display_page = \Drupal\Core\Entity\Entity\EntityViewDisplay::load('node.page.default');
if (!$view_display_page) {
  $view_display_page = \Drupal\Core\Entity\Entity\EntityViewDisplay::create([
    'targetEntityType' => 'node',
    'bundle' => 'page',
    'mode' => 'default',
    'status' => TRUE,
  ]);
}
$view_display_page->setComponent('field_description', ['label' => 'above', 'type' => 'text_default', 'weight' => 0])
  ->setComponent('field_banner_image', ['label' => 'hidden', 'type' => 'image', 'weight' => 1])
  ->setComponent('body', ['label' => 'hidden', 'type' => 'text_default', 'weight' => 2])
  ->save();

echo "✓ Form and View displays configured for 'news' and 'page'.\n";

// 5. Helper Function to Create SVG Managed Image Files
function create_news_image($title, $bg_color1, $bg_color2, $filename) {
  $clean_filename = preg_replace('/[^a-zA-Z0-9]/', '', $filename);
  $svg_content = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="600" viewBox="0 0 1200 600">
  <defs>
    <linearGradient id="g_{$clean_filename}" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$bg_color1}"/>
      <stop offset="100%" stop-color="{$bg_color2}"/>
    </linearGradient>
    <pattern id="grid_{$clean_filename}" width="50" height="50" patternUnits="userSpaceOnUse">
      <path d="M 50 0 L 0 0 0 50" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="1"/>
      <circle cx="50" cy="50" r="2.5" fill="rgba(255,255,255,0.25)"/>
    </pattern>
  </defs>
  <rect width="1200" height="600" fill="url(#g_{$clean_filename})"/>
  <rect width="1200" height="600" fill="url(#grid_{$clean_filename})"/>
  <circle cx="1050" cy="120" r="340" fill="rgba(255,255,255,0.09)"/>
  <circle cx="150" cy="480" r="290" fill="rgba(0,0,0,0.18)"/>
  <path d="M-100 500 Q 300 200 700 450 T 1300 300" stroke="rgba(255,255,255,0.18)" stroke-width="5" fill="none"/>
  <path d="M-100 420 Q 400 550 800 250 T 1300 400" stroke="rgba(255,255,255,0.12)" stroke-width="3" fill="none"/>
</svg>
SVG;

  $dir = 'public://news_images';
  \Drupal::service('file_system')->prepareDirectory($dir, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY);
  $uri = $dir . '/' . $filename;
  $file_system = \Drupal::service('file_system');
  $file_system->saveData($svg_content, $uri, \Drupal\Core\File\FileSystemInterface::EXISTS_REPLACE);

  $file = File::create([
    'uri' => $uri,
    'status' => 1,
  ]);
  $file->save();
  return $file;
}

// 6. Create News Articles (Minimum 3 items per category)
$sample_news = [
  // TECHNOLOGY
  [
    'title' => 'Quantum Neural Chips Achieve 100x Speedup in Real-Time Climate Simulation',
    'category' => 'Technology',
    'date' => '2026-08-18',
    'bg1' => '#4F46E5', 'bg2' => '#06B6D4',
    'img' => 'tech_quantum.svg',
    'body' => '<p>Researchers at the International Quantum Computing Institute have unveiled a groundbreaking 1,024-qubit neural processing architecture. The new chip set operates at ambient room temperatures using topological insulators, allowing climate modeling algorithms to run up to 100 times faster than on classical supercomputers.</p><blockquote>"This marks a momentous transition from experimental quantum physics into practical, planetary-scale intelligence," stated Dr. Aris Thorne.</blockquote><p>The breakthrough enables real-time forecasting of extreme weather patterns, ocean currents, and global atmospheric shifts with millimeter precision, giving emergency response networks unprecedented lead times.</p>'
  ],
  [
    'title' => 'Autonomous Renewable Microgrids Power 80% of Smart Urban Districts',
    'category' => 'Technology',
    'date' => '2026-08-16',
    'bg1' => '#2563EB', 'bg2' => '#3B82F6',
    'img' => 'tech_microgrids.svg',
    'body' => '<p>Urban municipalities across the globe are adopting decentralized microgrids managed by machine learning algorithms. The self-healing energy distribution networks automatically balance battery storage during peak demand cycles.</p><p>City administrators report zero grid downtime over the last 12 months alongside a 35% reduction in municipal energy costs.</p>'
  ],
  [
    'title' => 'Next-Gen Electric Aircraft Completes First Zero-Emission Cross-Country Flight',
    'category' => 'Technology',
    'date' => '2026-08-12',
    'bg1' => '#0284C7', 'bg2' => '#38BDF8',
    'img' => 'tech_aircraft.svg',
    'body' => '<p>Commercial aviation history was made today as the Aero-Volt 400 regional airliner completed a 1,200-mile non-stop flight relying solely on hydrogen fuel cell propulsion systems.</p>'
  ],

  // REGIONAL
  [
    'title' => 'Next-Gen High-Speed Transit Corridor Connects Regional Tech Centers',
    'category' => 'Regional',
    'date' => '2026-08-17',
    'bg1' => '#059669', 'bg2' => '#10B981',
    'img' => 'regional_transit.svg',
    'body' => '<p>Regional infrastructure authorities have officially inaugurated the Metro-Express magnetic levitation corridor, linking major technology parks and research hubs in under 20 minutes.</p><p>Powered entirely by solar power grids and localized geothermal storage, the new transit line reduces commuter carbon emissions by 94% while serving over 250,000 daily passengers.</p>'
  ],
  [
    'title' => 'Regional Agriculture Hybrid Farms Yield Record Harvest Using AI Drone Fleets',
    'category' => 'Regional',
    'date' => '2026-08-13',
    'bg1' => '#15803D', 'bg2' => '#22C55E',
    'img' => 'regional_farm.svg',
    'body' => '<p>Local agricultural cooperatives adopting automated crop monitoring drones and precision soil sensors report a 40% increase in harvest yields despite erratic seasonal rainfall.</p>'
  ],
  [
    'title' => 'Regional Smart Water Management Network Saves 40 Million Gallons Annually',
    'category' => 'Regional',
    'date' => '2026-08-09',
    'bg1' => '#0D9488', 'bg2' => '#14B8A6',
    'img' => 'regional_water.svg',
    'body' => '<p>Municipal water boards have deployed IoT ultrasonic leak detectors across regional pipeline networks, instantly detecting pressure fluctuations and saving over 40 million gallons of freshwater annually.</p>'
  ],

  // WORLD
  [
    'title' => 'International Space Station II Deploys Solar-Sail Orbital Telescope',
    'category' => 'World',
    'date' => '2026-08-14',
    'bg1' => '#4338CA', 'bg2' => '#6366F1',
    'img' => 'world_space.svg',
    'body' => '<p>Astronauts aboard the ISS II have successfully deployed the Helios-X solar sail telescope array. The ultra-light reflector will scan deep space for biosignatures in nearby exoplanet atmospheres.</p>'
  ],
  [
    'title' => 'Global Cyber Defense Alliance Launches Unified Threat Warning Protocol',
    'category' => 'World',
    'date' => '2026-08-11',
    'bg1' => '#B91C1C', 'bg2' => '#EF4444',
    'img' => 'world_cyber.svg',
    'body' => '<p>Over 40 nations have signed the Geneva Cyber Accord, establishing real-time threat telemetry sharing to protect critical power grids and banking infrastructures against automated exploits.</p>'
  ],
  [
    'title' => 'United Nations Passes Historic Treaty on Autonomous AI Safety Standards',
    'category' => 'World',
    'date' => '2026-08-08',
    'bg1' => '#1E40AF', 'bg2' => '#3B82F6',
    'img' => 'world_treaty.svg',
    'body' => '<p>Delegates at the UN General Assembly unanimously ratified global binding guidelines regulating frontier AI deployment, ensuring algorithmic transparency and human oversight across all member states.</p>'
  ],

  // BUSINESS
  [
    'title' => 'Global Clean Energy Investment Surpasses $2.5 Trillion Milestone',
    'category' => 'Business',
    'date' => '2026-08-15',
    'bg1' => '#D97706', 'bg2' => '#F59E0B',
    'img' => 'biz_energy.svg',
    'body' => '<p>International financial institutions report a record-breaking surge in capital allocation toward green hydrogen, offshore wind farms, and grid-scale energy storage startups.</p><p>Venture capital and institutional funds cite enhanced regulatory clarity and skyrocketing demand for zero-emission industrial power.</p>'
  ],
  [
    'title' => 'Tech Venture Capital Funding Rebounds With Focus on Green Robotics',
    'category' => 'Business',
    'date' => '2026-08-07',
    'bg1' => '#B45309', 'bg2' => '#D97706',
    'img' => 'biz_vc.svg',
    'body' => '<p>Global venture capital investments reached a two-year high as institutional funds directed over $45 billion into sustainable robotics, automated logistics, and carbon capture technologies.</p>'
  ],
  [
    'title' => 'Global Supply Chain Automation Reduces International Trade Delays',
    'category' => 'Business',
    'date' => '2026-08-06',
    'bg1' => '#7C2D12', 'bg2' => '#EA580C',
    'img' => 'biz_shipping.svg',
    'body' => '<p>Major international container ports utilizing autonomous electric gantry cranes and AI customs routing report a 60% reduction in cargo turnaround times across transatlantic shipping lanes.</p>'
  ],

  // SPORTS
  [
    'title' => 'Global Esports Championship Draws 50 Million Concurrent Virtual Viewers',
    'category' => 'Sports',
    'date' => '2026-08-10',
    'bg1' => '#7C3AED', 'bg2' => '#A855F7',
    'img' => 'sports_esports.svg',
    'body' => '<p>The Apex Cyber Arena finals broke global broadcasting records as millions tuned into spatial 3D holographic feeds to watch the world championship squad secure victory.</p>'
  ],
  [
    'title' => 'Next-Gen Smart Stadium Uses Bio-Metric Sensors for Enhanced Fan Experience',
    'category' => 'Sports',
    'date' => '2026-08-05',
    'bg1' => '#6D28D9', 'bg2' => '#9333EA',
    'img' => 'sports_stadium.svg',
    'body' => '<p>The newly unveiled Metropolis Arena features frictionless biometrics, instant AR replay integration, and zero-carbon food service, setting a new benchmark for modern sports venues.</p>'
  ],
  [
    'title' => 'AI Analytics Transform Tactical Coaching in International Football Leagues',
    'category' => 'Sports',
    'date' => '2026-08-04',
    'bg1' => '#4C1D95', 'bg2' => '#7C3AED',
    'img' => 'sports_ai.svg',
    'body' => '<p>Leading international football clubs are employing real-time spatial computer vision to track player fatigue, optimize tactical formations mid-match, and prevent soft-tissue injuries.</p>'
  ],
];

// Safely populate sample news nodes without deleting user-created nodes or uploaded images
foreach ($sample_news as $item) {
  $existing = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties([
    'type' => 'news',
    'title' => $item['title'],
  ]);

  if (empty($existing)) {
    $file = create_news_image($item['title'], $item['bg1'], $item['bg2'], $item['img']);
    $cat_id = $term_map[$item['category']] ?? reset($term_map);

    $node = Node::create([
      'type' => 'news',
      'title' => $item['title'],
      'status' => 1,
      'body' => [
        'value' => $item['body'],
        'format' => 'full_html',
      ],
      'field_news_date' => $item['date'],
      'field_category' => ['target_id' => $cat_id],
      'field_image' => [
        'target_id' => $file->id(),
        'alt' => $item['title'],
      ],
    ]);
    $node->save();
    echo "✓ Published news node: {$item['title']}\n";
  }
}

// 7. Create Basic Pages (About Us, Contact Us, Career) with field_description and field_banner_image
$pages_data = [
  [
    'title' => 'About Us',
    'path' => '/about-us',
    'description' => 'Delivering high-precision journalism, tech intelligence, and regional insight for a connected world.',
    'bg1' => '#1E1B4B', 'bg2' => '#4F46E5',
    'banner_file' => 'about_banner.svg',
    'body' => <<<HTML
<div class="apex-about-grid" style="padding-top: 1.5rem;">
  <div>
    <h2 style="font-size: 2.25rem; margin-bottom: 1.25rem; color: #0f172a;">Our Mission &amp; Editorial Standard</h2>
    <p style="font-size: 1.05rem; color: #334155; line-height: 1.8;">
      Apex Chronicle was established to bridge the gap between rapidly evolving global technologies and transparent, reliable journalism. Our international newsroom operates 24/7 to deliver verified reports on artificial intelligence, clean energy, market economies, and regional developments.
    </p>
    <p style="font-size: 1.05rem; color: #334155; line-height: 1.8;">
      Every story published on Apex Chronicle undergoes rigorous verification, data validation, and multi-tier editorial review to ensure maximum accuracy and objective reporting.
    </p>

    <div class="apex-stats-container">
      <div class="apex-stat-card">
        <div class="apex-stat-number">5M+</div>
        <div class="apex-stat-label" style="color: #334155;">Monthly Readers</div>
      </div>
      <div class="apex-stat-card">
        <div class="apex-stat-number">120+</div>
        <div class="apex-stat-label" style="color: #334155;">Global Correspondents</div>
      </div>
      <div class="apex-stat-card">
        <div class="apex-stat-number">99.8%</div>
        <div class="apex-stat-label" style="color: #334155;">Verification Accuracy</div>
      </div>
      <div class="apex-stat-card">
        <div class="apex-stat-number">24/7</div>
        <div class="apex-stat-label" style="color: #334155;">Live News Coverage</div>
      </div>
    </div>
  </div>

  <div>
    <div style="background: #ffffff; padding: 2.5rem; border-radius: 16px; border: 1px solid var(--border-color); box-shadow: var(--shadow-md);">
      <h3 style="font-size: 1.5rem; margin-bottom: 1rem; color: #0f172a;">Portfolio Showcase Notice</h3>
      <p style="color: #334155; font-size: 0.95rem; line-height: 1.6;">
        This website is built with <strong>Drupal 11</strong>, custom PHP twig architecture, taxonomy reference fields, description/banner image fields, responsive HTML5/CSS3 design tokens, and custom JS components to showcase full-stack web development capabilities.
      </p>
      <hr style="border: none; border-top: 1px solid var(--border-color); margin: 1.5rem 0;">
      <div style="display: flex; gap: 1rem; align-items: center;">
        <div style="width: 48px; height: 48px; background: rgba(99, 102, 241, 0.15); color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800;">AC</div>
        <div>
          <div style="font-weight: 700; color: #0f172a;">Apex Editorial Board</div>
          <div style="font-size: 0.85rem; color: #475569;">San Francisco &amp; Global Desks</div>
        </div>
      </div>
    </div>
  </div>
</div>
HTML
  ],
  [
    'title' => 'Contact Us',
    'path' => '/contact',
    'description' => 'Have a news tip, press release, or editorial inquiry? Our newsroom team is standing by 24/7.',
    'bg1' => '#0F172A', 'bg2' => '#06B6D4',
    'banner_file' => 'contact_banner.svg',
    'body' => <<<HTML
<div class="apex-contact-wrapper" style="padding-top: 1.5rem;">
  <div class="apex-contact-info-card">
    <h3 style="color: white !important; font-size: 1.5rem; margin-bottom: 1.5rem;">Newsroom Headquarters</h3>
    
    <div class="apex-info-item">
      <div class="apex-info-icon">📍</div>
      <div>
        <div style="font-weight: 700; color: white !important;">Global Headquarters</div>
        <div style="font-size: 0.9rem; color: #f1f5f9 !important;">100 Tech Chronicle Plaza, Suite 800<br>San Francisco, CA 94105</div>
      </div>
    </div>

    <div class="apex-info-item">
      <div class="apex-info-icon">✉️</div>
      <div>
        <div style="font-weight: 700; color: white !important;">Editorial Desk Email</div>
        <div style="font-size: 0.9rem; color: #f1f5f9 !important;">newsroom@apexchronicle.com</div>
      </div>
    </div>

    <div class="apex-info-item">
      <div class="apex-info-icon">📞</div>
      <div>
        <div style="font-weight: 700; color: white !important;">Direct Hotline</div>
        <div style="font-size: 0.9rem; color: #f1f5f9 !important;">+1 (800) 555-APEX-NEWS</div>
      </div>
    </div>

    <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #334155;">
      <div style="font-weight: 700; color: white !important; margin-bottom: 0.5rem;">Press Release Submissions</div>
      <p style="font-size: 0.85rem; color: #cbd5e1 !important;">Send encrypted tips or media kits directly to press@apexchronicle.com.</p>
    </div>
  </div>

  <div class="apex-form-card">
    <h3 style="font-size: 1.5rem; margin-bottom: 1.5rem; color: #0f172a;">Send Us a Message</h3>
    <form onsubmit="event.preventDefault(); alert('Thank you! Your message has been sent to Apex Chronicle editorial desk.');">
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="apex-form-group">
          <label for="contact-fname" style="color: #0f172a;">First Name</label>
          <input type="text" id="contact-fname" placeholder="John" required>
        </div>
        <div class="apex-form-group">
          <label for="contact-lname" style="color: #0f172a;">Last Name</label>
          <input type="text" id="contact-lname" placeholder="Doe" required>
        </div>
      </div>

      <div class="apex-form-group">
        <label for="contact-email" style="color: #0f172a;">Email Address</label>
        <input type="email" id="contact-email" placeholder="john.doe@example.com" required>
      </div>

      <div class="apex-form-group">
        <label for="contact-subject" style="color: #0f172a;">Inquiry Type</label>
        <select id="contact-subject">
          <option>General Editorial Inquiry</option>
          <option>Press Release Submission</option>
          <option>Technology News Tip</option>
          <option>Portfolio / Development Feedback</option>
        </select>
      </div>

      <div class="apex-form-group">
        <label for="contact-msg" style="color: #0f172a;">Message / News Details</label>
        <textarea id="contact-msg" rows="5" placeholder="Write your message here..." required></textarea>
      </div>

      <button type="submit" class="apex-btn" style="width: 100%;">Submit Message</button>
    </form>
  </div>
</div>
HTML
  ],
  [
    'title' => 'Career',
    'path' => '/career',
    'description' => 'Join our international newsroom of journalists, data engineers, and media creators shaping global intelligence.',
    'bg1' => '#312E81', 'bg2' => '#4338CA',
    'banner_file' => 'career_banner.svg',
    'body' => <<<HTML
<div class="apex-coming-soon" style="padding-top: 1.5rem;">
  <span class="apex-coming-badge">🚀 Careers Portal • Coming Soon</span>
  <h1 class="apex-coming-title" style="color: #0f172a;">Join the Future of Independent Journalism</h1>
  <p class="apex-coming-desc" style="color: #334155;">
    We are preparing to expand our international newsroom, data engineering team, and investigative tech desks. Stay tuned as we launch our new career portal.
  </p>

  <div class="apex-subscribe-box">
    <input type="email" id="career-notify-email" placeholder="Enter your email for job opening alerts...">
    <button onclick="alert('Subscribed! You will be notified as soon as Apex Chronicle opens career applications.');" class="apex-btn">Get Notified</button>
  </div>

  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; text-align: left; margin-top: 3rem;">
    <div style="background: #ffffff; padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm);">
      <h3 style="font-size: 1.1rem; margin-bottom: 0.5rem; color: var(--primary);">💻 Tech &amp; Engineering</h3>
      <p style="font-size: 0.9rem; color: #334155; margin: 0;">Full-stack Drupal developers, UI/UX designers, and cloud infrastructure engineers.</p>
    </div>

    <div style="background: #ffffff; padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm);">
      <h3 style="font-size: 1.1rem; margin-bottom: 0.5rem; color: #059669;">✍️ Senior Editors</h3>
      <p style="font-size: 0.9rem; color: #334155; margin: 0;">Specialized journalists in AI research, climate technology, and global markets.</p>
    </div>

    <div style="background: #ffffff; padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm);">
      <h3 style="font-size: 1.1rem; margin-bottom: 0.5rem; color: #d97706;">🌍 Regional Reporters</h3>
      <p style="font-size: 0.85rem; color: #334155; margin: 0;">On-the-ground correspondents in major tech hubs and regional economic centers.</p>
    </div>
  </div>
</div>
HTML
  ],
  [
    'title' => 'Coming Soon',
    'path' => '/coming-soon',
    'description' => 'Something extraordinary is launching soon on Apex Chronicle. Stay tuned for next-gen interactive media features.',
    'bg1' => '#312E81', 'bg2' => '#06B6D4',
    'banner_file' => 'coming_soon_banner.svg',
    'body' => <<<HTML
<div class="apex-coming-soon" style="padding-top: 1.5rem;">
  <span class="apex-coming-badge">🚀 Platform Feature • Launching Soon</span>
  <h1 class="apex-coming-title" style="color: #0f172a;">Apex Intelligence Studio &amp; Live Video Desks</h1>
  <p class="apex-coming-desc" style="color: #334155;">
    We are finalizing our real-time interactive news stream, live market dashboards, and AI podcast generation platform. Subscribe below to receive VIP early access.
  </p>

  <div class="apex-subscribe-box">
    <input type="email" id="coming-soon-email" placeholder="Enter your work email for priority access...">
    <button onclick="alert('Thank you! You have been added to the Apex VIP Early Access list.');" class="apex-btn">Notify Me</button>
  </div>

  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.75rem; text-align: left; margin-top: 3.5rem;">
    <div style="background: #ffffff; padding: 1.75rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm);">
      <h3 style="font-size: 1.15rem; margin-bottom: 0.5rem; color: var(--primary);">🎙️ Live Podcast Desks</h3>
      <p style="font-size: 0.9rem; color: #334155; margin: 0;">Daily AI-synthesized audio intelligence briefings curated for global leaders.</p>
    </div>

    <div style="background: #ffffff; padding: 1.75rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm);">
      <h3 style="font-size: 1.15rem; margin-bottom: 0.5rem; color: #059669;">📊 Interactive Markets</h3>
      <p style="font-size: 0.9rem; color: #334155; margin: 0;">Real-time stock indices, commodity tracking, and tech venture valuations.</p>
    </div>

    <div style="background: #ffffff; padding: 1.75rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm);">
      <h3 style="font-size: 1.15rem; margin-bottom: 0.5rem; color: #d97706;">🌐 Spatial 3D News</h3>
      <p style="font-size: 0.9rem; color: #334155; margin: 0;">Immersive 3D data visualization for breaking global events and space missions.</p>
    </div>
  </div>
</div>
HTML
  ],
];

// Clean existing basic pages to prevent duplicate aliases
// Safely populate basic pages without deleting user-created nodes or uploaded images
foreach ($pages_data as $p) {
  $existing = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties([
    'type' => 'page',
    'title' => $p['title'],
  ]);

  if (empty($existing)) {
    $banner_file = create_news_image($p['title'], $p['bg1'], $p['bg2'], $p['banner_file']);

    $node = Node::create([
      'type' => 'page',
      'title' => $p['title'],
      'status' => 1,
      'body' => [
        'value' => $p['body'],
        'format' => 'full_html',
      ],
      'field_description' => [
        'value' => $p['description'],
      ],
      'field_banner_image' => [
        'target_id' => $banner_file->id(),
        'alt' => $p['title'] . ' Banner',
      ],
      'path' => [
        'alias' => $p['path'],
      ],
    ]);
    $node->save();
    echo "✓ Created basic page: {$p['title']} ({$p['path']}) with description and banner image.\n";
  }
}

// 8. Configure Site Theme Settings
$config = \Drupal::configFactory()->getEditable('system.theme');
$config->set('default', 'apex_news')->save();

// Clear Drupal caches
\Drupal::service('cache.default')->deleteAll();
echo "✓ Cleared Drupal default cache.\n";
echo "🎉 Apex Chronicle Setup Completed Successfully!\n";
