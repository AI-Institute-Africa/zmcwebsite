@extends('layouts.portal')

@section('title', 'Payment History')
@section('page_title', 'PAYMENT HISTORY')

@section('content')
<div id="payment-history-page">
  <x-applicant.page-header title="Payment History" subtitle="Every fee you have paid or still need to pay, with downloadable receipts." icon="ri-bank-card-line"
    :crumbs="['Dashboard' => route('mediahouse.portal'), 'Payment History' => null]" />

  @include('portal.partials.payment_history', [
    'payments' => $payments ?? collect(),
    'refLabel' => 'Invoice / Reference',
    'defaultService' => 'Registration',
    'emptyHint' => 'Payment records will appear here once you make a payment for your application or renewal.',
    'footNote' => 'PayNow transactions are tracked and updated automatically.',
  ])
</div>
@endsection
