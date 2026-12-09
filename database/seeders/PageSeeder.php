<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $shop = 'RajKiran Tailors & Boutique';

        Page::query()->firstOrCreate(['slug' => 'about'], [
            'title' => 'About Us',
            'subtitle' => 'Ladies tailoring with heart, skill and a perfect fit.',
            'content' => <<<HTML
<h2>Our Story</h2>
<p>{$shop} began with a simple promise — every woman deserves clothes that fit her beautifully. What started as a small tailoring studio has grown into a boutique trusted by families for blouses, suits, lehengas, gowns and bridal wear.</p>
<p>Our tailors understand Indian silhouettes, fabrics and the details that make an outfit special: the right neckline, a sleeve that sits just so, hand-finished latkans and a fall that moves with you.</p>
<h2>Our Promise</h2>
<ul>
<li>Detailed measurements saved to your profile for every future order.</li>
<li>Honest pricing and clear trial and delivery dates.</li>
<li>Order updates on WhatsApp from cutting to delivery.</li>
<li>Free minor alterations within 7 days of delivery.</li>
</ul>
<p>Visit us for a consultation — we would love to create your next favourite outfit.</p>
HTML,
            'meta_title' => 'About Us',
            'meta_description' => "Learn about {$shop}, our tailoring experience and promise of a perfect fit.",
        ]);

        Page::query()->firstOrCreate(['slug' => 'privacy-policy'], [
            'title' => 'Privacy Policy',
            'content' => <<<HTML
<p>{$shop} respects your privacy. This policy explains what information we collect and how we use it.</p>
<h3>Information we collect</h3>
<ul>
<li>Your name, mobile number, WhatsApp number, email and address.</li>
<li>Body measurements and garment preferences that you share with us.</li>
<li>Order, appointment, invoice and payment records.</li>
</ul>
<h3>How we use your information</h3>
<p>We use your information only to provide tailoring services: stitching your garments, scheduling appointments, sending order and payment updates (including on WhatsApp), and issuing invoices.</p>
<h3>Sharing</h3>
<p>We do not sell your personal information. Messages are delivered through the WhatsApp Business platform provided by Meta. Payment and invoice records are kept as required by law.</p>
<h3>Your choices</h3>
<p>You can view and update your profile from your account, and ask us to stop WhatsApp notifications or delete your data at any time by contacting us.</p>
HTML,
            'meta_title' => 'Privacy Policy',
        ]);

        Page::query()->firstOrCreate(['slug' => 'terms-and-conditions'], [
            'title' => 'Terms & Conditions',
            'content' => <<<'HTML'
<h3>Orders</h3>
<p>An order is confirmed once measurements, design and price are agreed and an advance is paid where applicable. Delivery dates are estimates and may change for complex work or during peak seasons; we will inform you in advance.</p>
<h3>Fabric</h3>
<p>Customers are responsible for providing sufficient fabric. We are not responsible for shrinkage, colour bleeding or defects in fabric supplied by the customer.</p>
<h3>Trials &amp; alterations</h3>
<p>Minor alterations are free within 7 days of delivery. Changes to the agreed design after cutting may be charged.</p>
<h3>Payments</h3>
<p>The balance must be paid at the time of delivery. Advance payments are non-refundable once cutting has started.</p>
<h3>Collection</h3>
<p>Please collect your garments within 30 days of the delivery date. We are not responsible for garments uncollected after 90 days.</p>
HTML,
            'meta_title' => 'Terms & Conditions',
        ]);
    }
}
