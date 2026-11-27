<?php
/**
 * The Lankan Nomad - Sri Lanka Guide / Blog View (PAGE 07)
 * © Orbis Global - 2026
 *
 * Enhanced with eye-catching animations, glassmorphism, and atmospheric hero.
 */
?>

<!-- ==========================================================================
     10 SUGGESTED ARTICLES GRID: Interactive Read Cards
     ========================================================================== -->
<section class="section nomad-first-section" id="articles-list" style="background-color: #f7fafd; padding-bottom: 80px;">
  <div class="container">
    <div class="nomad-section-header text-center" data-animate="fade-up" style="max-width: 820px; margin: 0 auto 50px;">
      <span class="nomad-eyebrow">FIELD GUIDES &amp; READS</span>
      <h1 class="nomad-section-title">Suggested Article Guides</h1>
      <p class="nomad-section-desc" style="max-width: 740px; margin: 0 auto;">
        In-depth explorations written from practical on-the-ground experience across Sri Lanka.
      </p>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 28px; margin-top: 36px;">
      <?php foreach ($articles as $aIdx => $art): ?>
        <div style="background: #ffffff; border: 1px solid var(--color-border); border-radius: 22px; padding: 34px; box-shadow: 0 4px 20px rgba(3, 17, 38, 0.04); display: flex; flex-direction: column; transition: transform 0.35s ease, box-shadow 0.35s ease, border-color 0.35s ease;" 
             data-animate="fade-up" 
             data-delay="<?= 60 * ($aIdx % 4 + 1) ?>">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <span style="font-size: 0.78rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--color-primary); background: rgba(48, 71, 244, 0.08); padding: 5px 14px; border-radius: 9999px;">
              <?= htmlspecialchars($art['category']) ?>
            </span>
            <span style="font-size: 0.82rem; color: var(--color-text-muted); font-weight: 600;">
              <?= htmlspecialchars($art['readTime']) ?>
            </span>
          </div>

          <h3 style="font-size: 1.35rem; font-weight: 600; color: var(--color-navy); line-height: 1.3; margin-bottom: 12px;">
            <?= htmlspecialchars($art['title']) ?>
          </h3>

          <p style="font-size: 0.96rem; color: var(--color-text-body); line-height: 1.6; margin-bottom: 24px; flex: 1;">
            <?= htmlspecialchars($art['desc']) ?>
          </p>

          <a href="<?= url('/plan-your-stay?topic=' . urlencode($art['title'])) ?>" class="btn btn-outline" style="justify-content: center; margin-top: auto;">
            <span>Enquire on This Topic</span>
            <span class="arrow-circle">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
              </svg>
            </span>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ==========================================================================
     FEEDBACK SECTION: Reader & Service Improvement Form
     ========================================================================== -->
<section class="section" id="feedback-section" style="background-color: #ffffff; padding: 80px 0;">
  <div class="container">
    <div class="guide-feedback-card" data-animate="fade-up">
      <div class="text-center" style="max-width: 640px; margin: 0 auto 36px;">
        <span class="nomad-eyebrow">YOUR FEEDBACK MATTERS</span>
        <h2 class="nomad-section-title" style="font-size: clamp(1.85rem, 3vw, 2.4rem); margin-bottom: 12px;">
          Help us improve our guides &amp; services.
        </h2>
        <p class="nomad-section-desc" style="margin: 0 auto;">
          Was our Sri Lanka Guide helpful? Share what you loved, topics you'd like us to cover, or how we can make your stay planning better.
        </p>
      </div>

      <div id="guideFeedbackAlert" style="display: none;"></div>

      <?php if (!empty($feedbackSuccess)): ?>
        <div class="guide-alert guide-alert-success">
          <?= htmlspecialchars($feedbackSuccess) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($feedbackError)): ?>
        <div class="guide-alert guide-alert-error">
          <?= htmlspecialchars($feedbackError) ?>
        </div>
      <?php endif; ?>

      <form action="<?= url('/guide/feedback') ?>" method="POST" id="guideFeedbackForm" class="guide-feedback-form" novalidate>
        <!-- Star Rating -->
        <div class="gf-group gf-rating-group">
          <label class="gf-label">How helpful did you find our guide &amp; services? <span class="gf-req">*</span></label>
          <div class="gf-stars-wrap" id="gfStarGroup" role="radiogroup" aria-label="Rating from 1 to 5 stars">
            <?php
              $ratingLabels = [1 => 'Needs Work', 2 => 'Fair', 3 => 'Good', 4 => 'Very Helpful', 5 => 'Excellent'];
              foreach ($ratingLabels as $val => $labelText):
            ?>
              <button type="button"
                      class="gf-star-btn"
                      data-value="<?= $val ?>"
                      data-label="<?= htmlspecialchars($labelText) ?>"
                      aria-label="<?= $val ?> star - <?= htmlspecialchars($labelText) ?>">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                </svg>
              </button>
            <?php endforeach; ?>
            <span class="gf-rating-text" id="gfRatingText">Select a rating</span>
          </div>
          <input type="hidden" name="rating" id="gfRatingInput" value="">
        </div>

        <!-- Topic Area -->
        <div class="gf-group">
          <label for="gf_topic_area" class="gf-label">Which area is your feedback about? <span class="gf-req">*</span></label>
          <select name="topic_area" id="gf_topic_area" class="gf-control" required>
            <option value="" disabled selected>Select a guide or service area...</option>
            <option value="Accommodation & Stays">Accommodation &amp; Stays</option>
            <option value="Remote Work & Connectivity">Remote Work &amp; Connectivity</option>
            <option value="Transport & Getting Around">Transport &amp; Getting Around</option>
            <option value="Visas & Arrival Guidance">Visas &amp; Arrival Guidance</option>
            <option value="Local Experiences & Guides">Local Experiences &amp; Guides</option>
            <option value="Website & Overall Service">Website &amp; Overall Service</option>
          </select>
        </div>

        <!-- Optional Name & Email -->
        <div class="gf-row-2">
          <div class="gf-group">
            <label for="gf_name" class="gf-label">Your Name <span class="gf-opt">(Optional)</span></label>
            <input type="text" name="name" id="gf_name" class="gf-control" placeholder="e.g. Alex">
          </div>
          <div class="gf-group">
            <label for="gf_email" class="gf-label">Email <span class="gf-opt">(Optional, if you'd like a reply)</span></label>
            <input type="email" name="email" id="gf_email" class="gf-control" placeholder="alex@example.com">
          </div>
        </div>

        <!-- Feedback Message -->
        <div class="gf-group">
          <label for="gf_message" class="gf-label">Your Feedback <span class="gf-req">*</span></label>
          <textarea name="feedback_message" id="gf_message" rows="4" class="gf-control gf-textarea" placeholder="Tell us what worked well, what information was missing, or how we can improve our services..." required></textarea>
        </div>

        <div class="gf-submit-wrap">
          <button type="submit" class="btn btn-primary" id="gfSubmitBtn" style="padding: 15px 34px; font-size: 1rem;">
            <span class="btn-shimmer-sweep"></span>
            <span id="gfSubmitLabel">Submit Feedback</span>
            <span class="arrow-circle arrow-circle-white">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
              </svg>
            </span>
          </button>
        </div>
      </form>
    </div>
  </div>
</section>

<style>
  .guide-feedback-card {
    max-width: 860px;
    margin: 0 auto;
    background: #ffffff;
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 24px;
    padding: 48px;
    box-shadow: 0 14px 40px rgba(3, 17, 38, 0.06);
  }
  .guide-feedback-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
  }
  .gf-row-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
  }
  .gf-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
  .gf-label {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--color-navy, #004782);
  }
  .gf-req { color: #ef4444; }
  .gf-opt { font-weight: 400; color: var(--color-text-muted, #64748b); font-size: 0.82rem; }
  .gf-control {
    width: 100%;
    padding: 13px 16px;
    border: 1px solid #d4e3ee;
    border-radius: 12px;
    font-size: 0.96rem;
    color: #031126;
    background: #f8fbfe;
    transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    font-family: inherit;
  }
  .gf-control:focus {
    outline: none;
    border-color: var(--color-primary, #129be0);
    background: #ffffff;
    box-shadow: 0 0 0 4px rgba(18, 155, 224, 0.12);
  }
  .gf-textarea {
    resize: vertical;
    min-height: 115px;
  }
  .gf-stars-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    padding: 10px 14px;
    background: #f8fbfe;
    border: 1px solid #d4e3ee;
    border-radius: 12px;
  }
  .gf-star-btn {
    background: transparent;
    border: none;
    padding: 4px;
    cursor: pointer;
    color: #cbd5e1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.18s ease, color 0.18s ease;
  }
  .gf-star-btn:hover,
  .gf-star-btn.is-hovered {
    color: #fbbf24;
    transform: scale(1.12);
  }
  .gf-star-btn.is-selected {
    color: #f59e0b;
  }
  .gf-star-btn.is-selected svg,
  .gf-star-btn.is-hovered svg {
    fill: currentColor;
  }
  .gf-rating-text {
    margin-left: 8px;
    font-size: 0.88rem;
    font-weight: 600;
    color: var(--color-text-muted, #64748b);
  }
  .gf-submit-wrap {
    display: flex;
    justify-content: flex-start;
    margin-top: 6px;
  }
  .guide-alert {
    padding: 14px 18px;
    border-radius: 12px;
    font-size: 0.94rem;
    font-weight: 500;
    margin-bottom: 22px;
  }
  .guide-alert-success {
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #065f46;
  }
  .guide-alert-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
  }
  @media (max-width: 640px) {
    .guide-feedback-card { padding: 28px 20px; border-radius: 18px; }
    .gf-row-2 { grid-template-columns: 1fr; }
  }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var starButtons = document.querySelectorAll('#gfStarGroup .gf-star-btn');
  var ratingInput = document.getElementById('gfRatingInput');
  var ratingText = document.getElementById('gfRatingText');
  var form = document.getElementById('guideFeedbackForm');
  var alertBox = document.getElementById('guideFeedbackAlert');
  var submitBtn = document.getElementById('gfSubmitBtn');
  var submitLabel = document.getElementById('gfSubmitLabel');

  if (!form) return;

  function renderStars(selectedVal, hoverVal) {
    var activeVal = hoverVal || selectedVal;
    starButtons.forEach(function (btn) {
      var v = parseInt(btn.getAttribute('data-value'), 10);
      btn.classList.toggle('is-selected', v <= selectedVal && !hoverVal);
      btn.classList.toggle('is-hovered', hoverVal > 0 && v <= activeVal);
    });
  }

  starButtons.forEach(function (btn) {
    btn.addEventListener('mouseenter', function () {
      var val = parseInt(btn.getAttribute('data-value'), 10);
      renderStars(parseInt(ratingInput.value || '0', 10), val);
      ratingText.textContent = btn.getAttribute('data-label');
    });

    btn.addEventListener('mouseleave', function () {
      var current = parseInt(ratingInput.value || '0', 10);
      renderStars(current, 0);
      if (current > 0) {
        var activeBtn = document.querySelector('#gfStarGroup .gf-star-btn[data-value="' + current + '"]');
        ratingText.textContent = activeBtn ? activeBtn.getAttribute('data-label') : '';
      } else {
        ratingText.textContent = 'Select a rating';
      }
    });

    btn.addEventListener('click', function () {
      var val = parseInt(btn.getAttribute('data-value'), 10);
      ratingInput.value = val;
      renderStars(val, 0);
      ratingText.textContent = btn.getAttribute('data-label');
    });
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    alertBox.style.display = 'none';
    alertBox.className = 'guide-alert';

    var formData = new FormData(form);
    submitBtn.disabled = true;
    submitLabel.textContent = 'Submitting...';

    fetch(form.getAttribute('action'), {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      },
      body: formData
    })
    .then(function (res) { return res.json(); })
    .then(function (data) {
      alertBox.style.display = 'block';
      if (data.success) {
        alertBox.classList.add('guide-alert-success');
        alertBox.textContent = data.message;
        form.reset();
        ratingInput.value = '';
        renderStars(0, 0);
        ratingText.textContent = 'Select a rating';
      } else {
        alertBox.classList.add('guide-alert-error');
        alertBox.textContent = data.message || 'Please check your feedback and try again.';
      }
    })
    .catch(function () {
      alertBox.style.display = 'block';
      alertBox.classList.add('guide-alert-error');
      alertBox.textContent = 'Unable to submit right now. Please try again.';
    })
    .finally(function () {
      submitBtn.disabled = false;
      submitLabel.textContent = 'Submit Feedback';
    });
  });
});
</script>

<!-- ==========================================================================
     BLOG CLOSING CTA: Radiant Ambient Mesh Banner
     ========================================================================== -->
<section class="container" style="margin: 60px auto 80px;" data-animate="scale-up">
  <div class="enquiry-cta-section">
    <div class="enquiry-cta-mesh"></div>
    <div class="enquiry-cta-overlay"></div>
    <div class="enquiry-cta-content">
      <span class="nomad-eyebrow nomad-eyebrow-light">TAKE THE NEXT STEP</span>
      <h2 class="enquiry-cta-title text-white"><?= htmlspecialchars($blogCta['headline']) ?></h2>
      <p class="enquiry-cta-desc">
        <?= htmlspecialchars($blogCta['desc']) ?>
      </p>
      <div class="enquiry-cta-buttons">
        <a href="<?= url('/plan-your-stay') ?>" class="btn btn-primary" style="padding: 16px 36px; font-size: 1.05rem;">
          <span class="btn-shimmer-sweep"></span>
          <span><?= htmlspecialchars($blogCta['cta']) ?></span>
          <span class="arrow-circle arrow-circle-white">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <line x1="5" y1="12" x2="19" y2="12"></line>
              <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
          </span>
        </a>
      </div>
    </div>
  </div>
</section>
