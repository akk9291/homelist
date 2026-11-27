@extends('layouts.app')

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $email = $settings->contact_email ?? 'info@homelist.co.in';
    $isPrivacy = $page === 'privacy';
    $heading = $isPrivacy ? 'Privacy policy' : 'Terms of use';
    $updated = '17 November 2026';
@endphp

@section('title', $heading . ' | ' . $siteName)
@section('meta_description', $isPrivacy
    ? 'How ' . $siteName . ' collects, uses and protects the information you share when you search, save or inquire about properties.'
    : 'The terms that apply when you browse, list or inquire about properties on ' . $siteName . '.')

@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 pt-12 text-[#3A4459] leading-[1.75] [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-neem [&_h2]:mt-10 [&_h2]:mb-3 [&_p]:mb-4 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:mb-4 [&_li]:mb-1 [&_a]:text-primary-600 [&_a]:underline">
    <h1 class="font-display text-4xl sm:text-5xl font-bold text-neem">{{ $heading }}</h1>
    <p class="mt-3 text-sm text-[#667189]">Last updated {{ $updated }}</p>

    @if($isPrivacy)
        <p class="mt-8">This policy explains what information {{ $siteName }} collects when you use this website, how we use it, and the choices you have.</p>

        <h2>Information we collect</h2>
        <ul>
            <li><strong>Inquiries and messages:</strong> your name, phone number, email address and message when you contact an agent or our team.</li>
            <li><strong>Accounts:</strong> your name, email and password (stored encrypted) if you create an account, and the properties you save or compare.</li>
            <li><strong>Agents and owners:</strong> listing details, photos, contact details and documents you upload for verification.</li>
            <li><strong>Usage data:</strong> pages visited, device and browser type, and approximate location from your IP address, used to keep the site secure and improve it.</li>
        </ul>

        <h2>How we use it</h2>
        <ul>
            <li>To send your inquiry to the agent or owner of the property, and to reply to messages sent to our team.</li>
            <li>To run your account, wishlist and saved searches.</li>
            <li>To prevent spam, fraud and misuse of the site.</li>
            <li>To understand which pages and features are useful, so we can improve them.</li>
        </ul>
        <p>We do not sell your personal information.</p>

        <h2>Who we share it with</h2>
        <p>When you send an inquiry, your details go to the listing agent or owner so they can contact you. We also use service providers for hosting, email delivery and analytics, who process data only on our behalf. We may disclose information if required by law.</p>

        <h2>Cookies</h2>
        <p>We use essential cookies to keep you logged in and to remember your compare list. Analytics cookies, if enabled, help us understand site usage.</p>

        <h2>How long we keep it</h2>
        <p>We keep inquiries and account data for as long as needed to provide the service and meet legal obligations, then delete or anonymise it.</p>

        <h2>Your choices</h2>
        <p>You can ask us to access, correct or delete your personal information by writing to <a href="mailto:{{ $email }}">{{ $email }}</a>. You can delete saved properties from your account at any time.</p>

        <h2>Contact</h2>
        <p>Questions about this policy: <a href="mailto:{{ $email }}">{{ $email }}</a>@if($settings->contact_address), {{ $settings->contact_address }}@endif.</p>
    @else
        <p class="mt-8">By using {{ $siteName }} you agree to these terms. If you don't agree, please don't use the site.</p>

        <h2>What {{ $siteName }} is</h2>
        <p>{{ $siteName }} is a listings platform that connects people looking for property with agents and owners. We are not a party to any sale, rent or lease agreement made between users.</p>

        <h2>Listings</h2>
        <ul>
            <li>Listings are provided by agents and owners. We review listings but cannot guarantee that every detail, price or photo is accurate or that a property is still available.</li>
            <li>Always visit the property and verify ownership, approvals (including RERA registration where applicable) and documents before paying any money.</li>
            <li>Agents and owners must only post properties they are authorised to market, with accurate details and photos they have the right to use.</li>
        </ul>

        <h2>Accounts</h2>
        <p>You are responsible for keeping your login details secure and for activity on your account. We may suspend accounts that post misleading listings, spam or abuse other users.</p>

        <h2>Acceptable use</h2>
        <p>Don't copy listings or data from the site in bulk, attempt to break its security, or use it to send unsolicited messages.</p>

        <h2>Paid plans</h2>
        <p>Agent subscription plans and featured listings are billed as shown at checkout. Fees already paid are not refundable unless required by law.</p>

        <h2>Liability</h2>
        <p>The site is provided as is. To the extent allowed by law, {{ $siteName }} is not liable for losses arising from transactions between users or from reliance on listing information.</p>

        <h2>Changes</h2>
        <p>We may update these terms. The date above shows the latest version.</p>

        <h2>Contact</h2>
        <p>Questions about these terms: <a href="mailto:{{ $email }}">{{ $email }}</a>.</p>
    @endif
</article>
@endsection
