<section class="page-hero"><div class="container"><h1>Complete Payment</h1></div></section>
<section class="container" style="max-width:640px;margin:0 auto 3rem">
  <div class="panel-card" style="text-align:center">
    <p class="muted">Order <strong><?= e($order['order_number']) ?></strong></p>
    <h2 style="margin:.4rem 0 1rem">Pay <?= e(money((float) $order['total'])) ?></h2>
    <p>Secure payment powered by Razorpay. If the popup does not open, tap the button below.</p>
    <button class="btn btn-primary" type="button" id="payBtn">Pay Now</button>
    <p style="margin-top:1rem"><a href="<?= e(base_url('order-confirmation.php?order=' . urlencode($order['order_number']))) ?>">Skip for now / view order</a></p>
    <div id="payError" class="alert alert-error" style="display:none;margin-top:1rem;text-align:left"></div>
  </div>
</section>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function () {
  var options = {
    key: <?= json_encode($rz['key_id']) ?>,
    amount: <?= (int) $rz['amount'] ?>,
    currency: <?= json_encode($rz['currency']) ?>,
    name: <?= json_encode(setting('store_name', 'JASFIT')) ?>,
    description: <?= json_encode('Order ' . $order['order_number']) ?>,
    order_id: <?= json_encode($rz['razorpay_order_id']) ?>,
    prefill: {
      name: <?= json_encode($order['shipping_name'] ?? '') ?>,
      email: <?= json_encode($order['shipping_email'] ?? '') ?>,
      contact: <?= json_encode($order['shipping_phone'] ?? '') ?>
    },
    theme: { color: '#FF4B0B' },
    handler: function (response) {
      fetch(<?= json_encode(base_url('api/razorpay-verify.php')) ?>, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': <?= json_encode(csrf_token()) ?> },
        body: JSON.stringify({
          order_number: <?= json_encode($order['order_number']) ?>,
          razorpay_order_id: response.razorpay_order_id,
          razorpay_payment_id: response.razorpay_payment_id,
          razorpay_signature: response.razorpay_signature,
          csrf_token: <?= json_encode(csrf_token()) ?>
        })
      }).then(function (r) { return r.json(); }).then(function (data) {
        if (data.success) {
          window.location.href = <?= json_encode(base_url('order-confirmation.php?order=' . urlencode($order['order_number']))) ?>;
        } else {
          showError(data.message || 'Payment verification failed.');
        }
      }).catch(function () {
        showError('Network error while verifying payment.');
      });
    },
    modal: {
      ondismiss: function () {
        showError('Payment was cancelled. You can try again anytime from this page.');
      }
    }
  };

  function showError(msg) {
    var el = document.getElementById('payError');
    if (!el) return;
    el.style.display = 'block';
    el.textContent = msg;
  }

  function openCheckout() {
    try {
      var rzp = new Razorpay(options);
      rzp.on('payment.failed', function (resp) {
        showError((resp.error && resp.error.description) || 'Payment failed.');
      });
      rzp.open();
    } catch (e) {
      showError('Could not open Razorpay checkout.');
    }
  }

  document.getElementById('payBtn').addEventListener('click', openCheckout);
  openCheckout();
})();
</script>
