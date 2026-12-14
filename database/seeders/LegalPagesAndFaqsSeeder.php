<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fills the four policy pages (privacy, terms, refund, cookies) and the FAQ list
 * for Glowgirl Skincare Kenya, written to meet Google Merchant Center and
 * general e-commerce expectations (clear business identity, contact details,
 * returns, shipping, payments, privacy and cookies).
 *
 * - su_pages rows already exist (with empty content, inactive). This seeder fills
 *   their content, meta title/description and switches them on.
 * - Existing content is never overwritten unless OVERWRITE_EXISTING is true.
 * - FAQs are added only when the same question does not already exist.
 *
 * Review the business-specific details (return window, refund timing, delivery
 * wording) in the constants / text below and have the policies checked by a
 * lawyer before relying on them.
 *
 * Run: php artisan db:seed --class=LegalPagesAndFaqsSeeder
 */
class LegalPagesAndFaqsSeeder extends Seeder
{
    /** Set to true to replace content that is already saved on these pages. */
    private const OVERWRITE_EXISTING = false;

    private const COMPANY   = 'Glowgirl Skincare Kenya';
    private const SITE      = 'https://glowgirlskincare.co.ke';
    private const PHONE     = '0793830182';
    private const WHATSAPP  = '254793830182';
    private const EFFECTIVE = '14 December 2026';

    public function run(): void
    {
        DB::transaction(function () {
            $pages = 0;
            foreach ($this->pages() as $slug => $page) {
                $row = DB::table('su_pages')->where('slug', $slug)->first();
                $content = $this->fill($page['content']);

                $data = [
                    'title'            => $page['title'],
                    'content'          => $content,
                    'meta_title'       => $page['meta_title'],
                    'meta_description' => $page['meta_description'],
                    'is_active'        => 1,
                ];

                if (! $row) {
                    DB::table('su_pages')->insert(['slug' => $slug] + $data);
                    $pages++;
                } elseif (self::OVERWRITE_EXISTING || trim(strip_tags((string) $row->content)) === '') {
                    DB::table('su_pages')->where('id', $row->id)->update($data);
                    $pages++;
                }
            }

            $faqs = 0;
            $position = (int) DB::table('su_faqs')->max('position');
            foreach ($this->faqs() as [$question, $answer]) {
                if (DB::table('su_faqs')->where('question', $question)->exists()) {
                    continue;
                }
                DB::table('su_faqs')->insert([
                    'question'  => $question,
                    'answer'    => $this->fill($answer),
                    'position'  => ++$position,
                    'is_active' => 1,
                ]);
                $faqs++;
            }

            $this->command?->info("Pages written: {$pages}, FAQs added: {$faqs}");
        });
    }

    private function fill(string $text): string
    {
        return strtr($text, [
            '[[COMPANY]]'   => self::COMPANY,
            '[[SITE]]'      => self::SITE,
            '[[PHONE]]'     => self::PHONE,
            '[[WHATSAPP]]'  => self::WHATSAPP,
            '[[EFFECTIVE]]' => self::EFFECTIVE,
        ]);
    }

    // =====================================================================
    // Pages
    // =====================================================================
    private function pages(): array
    {
        return [
            'privacy-policy' => [
                'title'            => 'Privacy Policy',
                'meta_title'       => 'Privacy Policy | Glowgirl Skincare Kenya',
                'meta_description' => 'How Glowgirl Skincare Kenya collects, uses, shares and protects your personal data, and the rights you have under the Kenya Data Protection Act, 2019.',
                'content'          => <<<'HTML'
<p><strong>Effective date:</strong> [[EFFECTIVE]]</p>
<p>This Privacy Policy explains how [[COMPANY]] ("Glowgirl", "we", "us", "our") collects, uses, shares and protects your personal data when you visit [[SITE]], create an account, place an order or contact us. We handle personal data in line with the Data Protection Act, 2019 of Kenya and, for customers in Uganda, the Data Protection and Privacy Act, 2019.</p>

<h2>1. Who we are</h2>
<p>[[COMPANY]] is an online skincare retailer based in Nairobi, Kenya. For the purposes of data protection law we are the data controller of the personal data described in this policy. Our contact details are shown at the bottom of this page.</p>

<h2>2. Personal data we collect</h2>
<h3>Information you give us</h3>
<ul>
<li><strong>Account details:</strong> your name, email address, phone number and password when you register, or your Google account name and email if you sign in with Google.</li>
<li><strong>Order and delivery details:</strong> delivery address, county and town, phone number, order history, and any delivery notes.</li>
<li><strong>Payment details:</strong> the payment method you choose and the phone number or email used for payment (for example an M-Pesa number). Card payments are processed by our payment providers, and we do not store your full card number or PIN.</li>
<li><strong>Communications:</strong> messages you send through our contact form, WhatsApp, phone or email, product reviews, and newsletter subscriptions.</li>
<li><strong>Loyalty, wallet and referral activity:</strong> points earned and redeemed, wallet balance and transactions, and referral codes you use or share.</li>
</ul>
<h3>Information collected automatically</h3>
<ul>
<li><strong>Technical data:</strong> IP address, browser type, device type, pages viewed and the date and time of your visit.</li>
<li><strong>Cart and wishlist data:</strong> items you add to your cart or wishlist, which helps us keep your basket and send reminders about items you left behind.</li>
<li><strong>Cookie data:</strong> see our <a href="/cookie-policy">Cookie Policy</a>. Analytics cookies are only used if you accept them.</li>
</ul>

<h2>3. How we use your personal data</h2>
<ul>
<li>To create and manage your account and to process, deliver and track your orders.</li>
<li>To take payment, issue refunds and prevent fraud.</li>
<li>To respond to your questions, requests, returns and complaints.</li>
<li>To run our loyalty, wallet and referral programmes.</li>
<li>To send order updates, and, where you have agreed, newsletters and offers. You can unsubscribe at any time using the link in any email.</li>
<li>To send reminders about items left in your cart.</li>
<li>To keep the website secure, understand how it is used and improve it.</li>
<li>To meet our legal, tax and accounting obligations.</li>
</ul>

<h2>4. Our legal bases</h2>
<p>We process personal data where it is necessary to perform our contract with you (for example, delivering your order), where you have given consent (for example, marketing emails and optional cookies), where we have a legal obligation, and where it is in our legitimate interests to run, secure and improve our business, provided these interests are not overridden by your rights.</p>

<h2>5. Who we share your data with</h2>
<p>We do not sell your personal data. We share it only with people who help us run the store, and only as much as they need:</p>
<ul>
<li>delivery and courier partners, so that your order reaches you;</li>
<li>payment providers and banks, such as mobile money and card payment services, to take payments and process refunds;</li>
<li>email, SMS and messaging providers that send you order updates and, with your consent, marketing messages;</li>
<li>website hosting, security and analytics providers;</li>
<li>professional advisers such as accountants and lawyers; and</li>
<li>the police, courts, tax or regulatory authorities where the law requires us to.</li>
</ul>

<h2>6. International transfers</h2>
<p>Some of our service providers (for example, email, hosting or analytics providers) may process data outside Kenya. Where this happens, we take steps to make sure your data is protected to a standard that meets the requirements of the Data Protection Act, 2019.</p>

<h2>7. How long we keep your data</h2>
<p>We keep personal data only for as long as needed for the purposes above. Order and payment records are kept for the period required by tax and accounting law. Account data is kept while your account is active. When data is no longer needed, we delete or anonymise it.</p>

<h2>8. How we protect your data</h2>
<p>We use reasonable technical and organisational measures to protect personal data, including encrypted connections (HTTPS), access controls and password protection. No online service is completely secure, so please use a strong, unique password and keep it private.</p>

<h2>9. Your rights</h2>
<p>You have the right to:</p>
<ul>
<li>be informed about how your data is used;</li>
<li>access the personal data we hold about you;</li>
<li>ask us to correct inaccurate or incomplete data;</li>
<li>ask us to delete your data, subject to our legal obligations;</li>
<li>object to, or ask us to restrict, certain processing, including direct marketing;</li>
<li>receive your data in a portable format where this applies; and</li>
<li>withdraw your consent at any time, without affecting processing already carried out.</li>
</ul>
<p>To use these rights, contact us using the details below. You can also request deletion of your account on our <a href="/account-deletion">account deletion page</a>. We may need to verify your identity before acting on a request, and we aim to respond within 30 days.</p>

<h2>10. Children</h2>
<p>Our store is intended for adults aged 18 and over. We do not knowingly collect personal data from children. If you believe a child has given us personal data, please contact us and we will delete it.</p>

<h2>11. Links to other websites</h2>
<p>Our website may link to third-party websites such as social media platforms. We are not responsible for their privacy practices, so please read their policies before sharing your data.</p>

<h2>12. Changes to this policy</h2>
<p>We may update this policy from time to time. The latest version will always be on this page with its effective date. If we make significant changes, we will tell you through the website or by email.</p>

<h2>13. Contact us and complaints</h2>
<p>If you have questions about this policy or want to use your rights, contact [[COMPANY]] by phone or WhatsApp on <a href="tel:[[PHONE]]">[[PHONE]]</a>, through our <a href="/contact">contact page</a>, or at our shop in Nairobi (see the contact details below).</p>
<p>If you are not satisfied with how we handle your data, you have the right to complain to the Office of the Data Protection Commissioner in Kenya (<a href="https://www.odpc.go.ke" rel="noopener">www.odpc.go.ke</a>) or, for customers in Uganda, the Personal Data Protection Office.</p>
HTML,
            ],

            'terms-and-conditions' => [
                'title'            => 'Terms and Conditions',
                'meta_title'       => 'Terms and Conditions | Glowgirl Skincare Kenya',
                'meta_description' => 'The terms that apply when you browse, order and pay for skincare products from Glowgirl Skincare Kenya, including pricing, delivery, returns and your responsibilities.',
                'content'          => <<<'HTML'
<p><strong>Effective date:</strong> [[EFFECTIVE]]</p>
<p>These Terms and Conditions ("Terms") govern your use of [[SITE]] (the "Website") and any purchase you make from [[COMPANY]] ("Glowgirl", "we", "us", "our"). By using the Website or placing an order, you agree to these Terms. If you do not agree, please do not use the Website.</p>

<h2>1. About us</h2>
<p>[[COMPANY]] sells skincare products online and from our shops in Nairobi, Kenya. You can reach us by phone or WhatsApp on <a href="tel:[[PHONE]]">[[PHONE]]</a> or through our <a href="/contact">contact page</a>. Our shop addresses are listed in the contact details at the bottom of this page.</p>

<h2>2. Eligibility and your account</h2>
<ul>
<li>You must be at least 18 years old, or have the permission of a parent or guardian, to place an order.</li>
<li>You may need an account to check out or use features such as the wishlist, loyalty points and order tracking. Keep your login details confidential and tell us straight away if you suspect unauthorised use.</li>
<li>You must give accurate and complete information, including a correct delivery address and phone number.</li>
</ul>

<h2>3. Products and product information</h2>
<ul>
<li>We take care to describe and photograph our products accurately. Colours, packaging and labelling may differ slightly from the images on screen, and manufacturers may update packaging or formulations without notice.</li>
<li>Our products are cosmetic products. Descriptions of benefits describe typical results from regular use, and results differ from person to person. Our content is not medical advice and is not a substitute for advice from a doctor or dermatologist.</li>
<li>Always read the label and ingredients before use and do a patch test first. Stop using a product and seek medical advice if you have an adverse reaction. If you have a skin condition, are pregnant or breastfeeding, or have allergies, check with a healthcare professional before using a new product.</li>
</ul>

<h2>4. Prices</h2>
<p>Prices are shown in Kenyan shillings (KES) and, where offered, in Ugandan shillings (UGX). The total you pay, including any applicable taxes and the delivery charge, is shown at checkout before you confirm your order. We may change prices at any time, but a price change does not affect an order we have already confirmed. If we find an obvious pricing error, we may cancel the order and refund you in full.</p>

<h2>5. Placing and accepting orders</h2>
<p>When you place an order you are making an offer to buy. We will email or message you to confirm receipt, and a contract is formed when we confirm that your order has been accepted or dispatched. We may decline or cancel an order, for example if an item is out of stock, if we cannot deliver to your address, or if we suspect fraud. If we cancel an order you have paid for, we will refund you in full.</p>

<h2>6. Payment</h2>
<p>The payment methods available are shown at checkout and may include mobile money, card payments, bank transfer and pay on delivery, depending on your location and the items in your order. Payments are processed by our payment providers, who have their own terms. An order is only processed once payment is received or, for pay on delivery orders, once we have confirmed it with you.</p>

<h2>7. Delivery</h2>
<ul>
<li>We deliver within Kenya and to selected locations in Uganda. The delivery charge depends on your location and the size and weight of your order, and is shown at checkout.</li>
<li>Delivery times are estimates, not guarantees, and depend on your location, courier availability and public holidays. We will tell you about any significant delay.</li>
<li>Please make sure someone is available to receive the order and that your phone is on. If we cannot reach you or deliver after reasonable attempts, we may return the order and you may be charged for redelivery.</li>
<li>You can follow your order using our <a href="/track-order">order tracking page</a>.</li>
<li>Ownership of the goods and the risk of loss pass to you when the order is delivered to you.</li>
<li>Please check your parcel when it arrives and tell us promptly if anything is damaged, missing or wrong.</li>
</ul>

<h2>8. Returns and refunds</h2>
<p>Our <a href="/refund-policy">Refund Policy</a> explains when you can return a product and how refunds work. It forms part of these Terms.</p>

<h2>9. Out-of-stock and pre-order items</h2>
<p>Stock levels change quickly. Where an item is offered for pre-order or backorder, we will tell you on the product page and we will confirm the expected availability when you order. If an item cannot be supplied, we will offer you a refund or an alternative.</p>

<h2>10. Discounts, loyalty points, wallet and referrals</h2>
<ul>
<li>Coupons and promotions are subject to the conditions shown with them, may be limited in time or quantity, and cannot be exchanged for cash.</li>
<li>Loyalty points, wallet credit and referral rewards are governed by the rules shown in your account. We may change or end these programmes, and we may cancel points or credit that were obtained through misuse or fraud.</li>
</ul>

<h2>11. Reviews and content you submit</h2>
<p>If you post a review or other content, you confirm that it is honest, that it is your own, and that it does not break the law or the rights of others. You give us a free, non-exclusive right to display it on the Website and in our marketing. We may remove content that is offensive, misleading or unlawful.</p>

<h2>12. Acceptable use</h2>
<p>You must not misuse the Website, including by attempting to gain unauthorised access, introducing harmful code, scraping data without permission, placing fraudulent orders or using the Website for any unlawful purpose.</p>

<h2>13. Intellectual property</h2>
<p>The Website and its content, including the Glowgirl name, logo, text, images and design, belong to us or our licensors and are protected by law. You may view and print pages for your personal use, but you may not copy, reproduce or use them commercially without our written permission. Brand names and trademarks of the products we sell belong to their respective owners.</p>

<h2>14. Our responsibility to you</h2>
<p>We will provide the Website and our products with reasonable care and skill, and our products are expected to be of satisfactory quality and fit for the purpose described. Nothing in these Terms excludes or limits any right you have under the Consumer Protection Act, 2012 or other law that cannot be excluded. Subject to that, we are not liable for indirect or consequential loss, for loss caused by events beyond our reasonable control, or for any use of a product that is contrary to its label or instructions. Our total liability for any order is limited to the amount you paid for that order.</p>

<h2>15. Privacy and cookies</h2>
<p>Our <a href="/privacy-policy">Privacy Policy</a> and <a href="/cookie-policy">Cookie Policy</a> explain how we use your personal data and cookies.</p>

<h2>16. Governing law and disputes</h2>
<p>These Terms are governed by the laws of Kenya. If you have a complaint, please contact us first so we can try to resolve it. If we cannot resolve it, the courts of Kenya have jurisdiction, although you may have the right to take your complaint to a consumer protection body in your country.</p>

<h2>17. Changes to these Terms</h2>
<p>We may update these Terms from time to time. The version on this page when you place an order is the one that applies to that order.</p>

<h2>18. Contact us</h2>
<p>If you have any questions about these Terms, please contact us using the details below.</p>
HTML,
            ],

            'refund-policy' => [
                'title'            => 'Refund Policy',
                'meta_title'       => 'Refund and Returns Policy | Glowgirl Skincare Kenya',
                'meta_description' => 'How to return a product or get a refund from Glowgirl Skincare Kenya: return window, eligible items, damaged or wrong orders, and how long refunds take.',
                'content'          => <<<'HTML'
<p><strong>Effective date:</strong> [[EFFECTIVE]]</p>
<p>We want you to be happy with your Glowgirl order. This policy explains when you can return a product, how to start a return, and how refunds are made.</p>

<h2>1. Return window</h2>
<p>You can ask to return an item within <strong>7 days of delivery</strong>. Please contact us within this period so we can approve the return.</p>

<h2>2. Items that can be returned</h2>
<p>To be accepted, a returned item must be:</p>
<ul>
<li>unused, unopened and with its seal, safety film and tamper protection intact;</li>
<li>in its original packaging and in the condition you received it; and</li>
<li>accompanied by your order number or proof of purchase.</li>
</ul>

<h2>3. Items we cannot take back</h2>
<p>For hygiene and safety reasons, we cannot accept returns of skincare products that have been opened, used or tested, unless they are faulty, damaged or not as described (see section 4). We also cannot accept returns of items marked as final sale or clearance at the time of purchase, or of items damaged after delivery through misuse.</p>

<h2>4. Damaged, faulty or wrong items</h2>
<p>If your order arrives damaged, leaking, faulty or is not what you ordered, please contact us within <strong>48 hours of delivery</strong> and send clear photos of the product, its packaging and the delivery packaging. Once we confirm the problem, we will send you a replacement or give you a full refund, including the delivery charge, and we will cover the cost of returning the item.</p>

<h2>5. If you have a reaction to a product</h2>
<p>Stop using the product and seek medical advice if you have a reaction. Contact us and tell us the product name, batch number if available and when you used it. We will review each case with care and may offer a refund, replacement or store credit.</p>

<h2>6. How to start a return</h2>
<ol>
<li>Contact us by WhatsApp or phone on <a href="tel:[[PHONE]]">[[PHONE]]</a>, or through our <a href="/contact">contact page</a>, within the return window.</li>
<li>Give your order number, the item you want to return, the reason, and photos if the item is damaged or wrong.</li>
<li>We will confirm if the return is approved and tell you how and where to send or bring the item back. You can also bring it to one of our shops in Nairobi.</li>
<li>We inspect the item when we receive it and confirm your refund or replacement.</li>
</ol>
<p>Please do not send items back before we have approved the return. Returns we have not approved may not be accepted.</p>

<h2>7. Return costs</h2>
<p>If the return is because of our error (a damaged, faulty or wrong item), we pay for the return. For all other approved returns, you are responsible for the cost of sending the item back.</p>

<h2>8. Refunds</h2>
<ul>
<li>Approved refunds are made to the <strong>original payment method</strong>, for example back to the M-Pesa number or card you paid with. If you prefer, you can choose store credit in your Glowgirl wallet instead.</li>
<li>For pay on delivery orders, we will refund you by M-Pesa or bank transfer using details you give us.</li>
<li>Refunds are processed within <strong>7 working days</strong> after we approve the return. Card and bank refunds may take longer to appear, depending on your bank or payment provider.</li>
<li>Standard delivery charges are not refunded for returns that are not our error.</li>
</ul>

<h2>9. Exchanges</h2>
<p>If you would like a different product or size, contact us within the return window. Subject to stock, we can exchange eligible items or arrange a refund so you can place a new order.</p>

<h2>10. Cancelling an order</h2>
<p>You can cancel an order free of charge before it is dispatched. Contact us as soon as possible with your order number. If you have already paid, we will refund you as described above. Once an order has been dispatched, the return rules above apply.</p>

<h2>11. Orders that do not arrive</h2>
<p>If your order has not arrived within the delivery time we gave you, contact us. We will trace the parcel with the courier and, if it cannot be delivered, send a replacement or refund you in full.</p>

<h2>12. Questions</h2>
<p>If you are unsure about anything in this policy, contact us using the details below and we will gladly help.</p>
HTML,
            ],

            'cookie-policy' => [
                'title'            => 'Cookie Policy',
                'meta_title'       => 'Cookie Policy | Glowgirl Skincare Kenya',
                'meta_description' => 'What cookies Glowgirl Skincare Kenya uses, why we use them, and how you can accept, reject or manage them.',
                'content'          => <<<'HTML'
<p><strong>Effective date:</strong> [[EFFECTIVE]]</p>
<p>This Cookie Policy explains how [[COMPANY]] ("Glowgirl", "we", "us") uses cookies and similar technologies on [[SITE]]. It should be read with our <a href="/privacy-policy">Privacy Policy</a>.</p>

<h2>1. What are cookies?</h2>
<p>Cookies are small text files that a website saves on your device when you visit it. They help the website work, remember your choices and understand how it is used. Similar technologies, such as local storage, work in much the same way, and we refer to all of them as "cookies" in this policy.</p>

<h2>2. The cookies we use</h2>
<h3>Essential cookies (always on)</h3>
<p>These are needed for the store to work and cannot be switched off in our systems. They keep you signed in, remember what is in your cart, keep checkout secure and protect against fraud. Without them, parts of the store would not work.</p>
<h3>Preference cookies</h3>
<p>These remember choices you make, such as your cookie choice, so that we do not keep asking you.</p>
<h3>Analytics cookies (only with your consent)</h3>
<p>If you click "Accept optional cookies", we use analytics, such as Google Analytics, to understand how visitors use the store, for example which pages are popular and where visitors have difficulty. This information is used to improve the store. We do not load analytics cookies if you reject optional cookies.</p>

<table>
<thead>
<tr><th>Cookie</th><th>Purpose</th><th>Type</th><th>Duration</th></tr>
</thead>
<tbody>
<tr><td>Session cookie</td><td>Keeps you signed in and remembers your cart during your visit</td><td>Essential</td><td>Session, or until you sign out</td></tr>
<tr><td>XSRF-TOKEN</td><td>Protects forms and checkout against cross-site request forgery</td><td>Essential</td><td>Session</td></tr>
<tr><td>glowgirl_cookie_consent</td><td>Stores your choice about optional cookies</td><td>Preference</td><td>7 days</td></tr>
<tr><td>referral_code</td><td>Remembers a referral link you followed so the reward can be applied</td><td>Functional</td><td>Short period</td></tr>
<tr><td>Google Analytics cookies (for example _ga)</td><td>Measure visits and usage in a way that does not identify you personally</td><td>Analytics (consent needed)</td><td>Up to 2 years</td></tr>
</tbody>
</table>

<h2>3. Third-party cookies</h2>
<p>Some services we use, such as payment providers during checkout, embedded maps, social media links or video, may set their own cookies. We do not control these cookies, so please see the privacy and cookie policies of those providers for details.</p>

<h2>4. Your choices</h2>
<ul>
<li><strong>Cookie banner:</strong> you can accept or reject optional cookies when the banner appears. We ask again after 7 days, and you can change your mind at any time by clearing the "glowgirl_cookie_consent" cookie in your browser.</li>
<li><strong>Browser settings:</strong> most browsers let you block or delete cookies. Blocking essential cookies may stop parts of the store, such as the cart and checkout, from working.</li>
<li><strong>Google Analytics opt-out:</strong> you can also install the Google Analytics opt-out browser add-on.</li>
</ul>

<h2>5. Changes to this policy</h2>
<p>We may update this Cookie Policy if we change the cookies we use or the law changes. The latest version will always be on this page.</p>

<h2>6. Contact us</h2>
<p>If you have any questions about cookies, please contact us using the details below.</p>
HTML,
            ],
        ];
    }

    // =====================================================================
    // FAQs (plain text, shown with line breaks preserved)
    // =====================================================================
    private function faqs(): array
    {
        return [
            ['How do I place an order?',
             "Browse our products, add the items you want to your cart and go to checkout. Enter your delivery details, choose a payment method and confirm your order. You will receive a confirmation once your order is received.\n\nYou can also contact us on WhatsApp ([[PHONE]]) if you would like help choosing products or placing an order."],
            ['Do I need an account to shop?',
             "An account makes shopping faster and lets you track orders, save a wishlist and earn loyalty points. You can create one at checkout or from the sign-up page."],
            ['What payment methods do you accept?',
             "The payment methods available to you are shown at checkout. Depending on your location and order, these can include mobile money, card payments, bank transfer and pay on delivery. All online payments are processed securely by our payment providers."],
            ['Can I pay when my order is delivered?',
             "Yes, pay on delivery is available for eligible orders and locations. If it is available for your order, you will see it as an option at checkout. Please have the exact amount ready for the rider."],
            ['Where do you deliver?',
             "We deliver across Kenya and to selected locations in Uganda. Choose your county and town at checkout to see the delivery charge for your location."],
            ['How much does delivery cost and how long does it take?',
             "The delivery charge depends on your location and the size and weight of your order, and is shown at checkout before you pay. Delivery times depend on where you are. Orders within Nairobi are usually quicker than deliveries to other counties. We will confirm the expected delivery time when we process your order."],
            ['How can I track my order?',
             "Use the Track an Order page on our website with your order number, or sign in to your account to see your order status. You can also message us on WhatsApp with your order number."],
            ['Can I change or cancel my order?',
             "Yes, as long as it has not been dispatched. Contact us as soon as possible with your order number and we will help. If you already paid, we will refund you."],
            ['What is your return and refund policy?',
             "You can ask to return an unused, unopened product within 7 days of delivery. If your order arrives damaged, faulty or wrong, contact us within 48 hours with photos and we will replace it or refund you. Please read our Refund Policy for the full details."],
            ['How long do refunds take?',
             "Approved refunds are processed within 7 working days, to the payment method you used or to your Glowgirl wallet if you prefer. Card and bank refunds may take a little longer to show, depending on your bank."],
            ['My order arrived damaged or wrong. What should I do?',
             "We are sorry about that. Contact us on WhatsApp or by phone within 48 hours of delivery and send clear photos of the item and the packaging. We will arrange a replacement or a full refund."],
            ['How do I know which products suit my skin?',
             "Tell us about your skin type and concerns, such as dryness, dullness, breakouts or dark marks, and our team will suggest a routine. Message us on WhatsApp for free guidance. Always read the label and ingredients before use."],
            ['Should I do a patch test before using a new product?',
             "Yes. Apply a small amount to a discreet area, such as behind the ear or inner forearm, and wait 24 hours before using the product on your face or body. Stop using a product and seek medical advice if you have a reaction."],
            ['Are your products safe to use during pregnancy?',
             "Some skincare ingredients are not recommended during pregnancy or breastfeeding. Please check the ingredients list and speak to your doctor or healthcare professional before using a new product."],
            ['Do I get rewards for shopping with you?',
             "Yes. Signed-in customers can earn loyalty points on eligible orders and use referral codes. You can see your points and rewards in your account."],
            ['Can I visit your shop?',
             "Yes. You can visit us in Nairobi. Our shop addresses are listed on the Contact page and at the bottom of every page."],
            ['How do I contact Glowgirl?',
             "Call or WhatsApp us on [[PHONE]], use the contact form on our Contact page, or visit one of our shops in Nairobi. We reply as quickly as we can."],
            ['How is my personal information used?',
             "We use your details only to process your orders, run your account and, if you agree, send you updates and offers. We never sell your data. Please read our Privacy Policy to learn more about how we protect it and your rights."],
        ];
    }
}
