/* ============================================
   PULSE BANK - MAIN JS
   Preloader · Dark Mode · Hamburger · Scroll
   Animations · Step Wizard
   ============================================ */

// ---- DARK MODE (run before DOM) ----
(function(){
  const t=localStorage.getItem('theme')||'light';
  if(t==='dark'){document.documentElement.classList.add('dark-mode');document.body.classList.add('dark-mode')}
})();

// ---- DOM READY ----
document.addEventListener('DOMContentLoaded',function(){

  // ---- PRELOADER ----
  const preloader=document.querySelector('.preloader');
  if(preloader){
    window.addEventListener('load',function(){
      setTimeout(()=>preloader.classList.add('hidden'),400);
      setTimeout(()=>{if(preloader.parentNode)preloader.parentNode.removeChild(preloader)},1000);
    });
    // Fallback
    setTimeout(()=>{if(preloader)preloader.classList.add('hidden')},3000);
  }

  // ---- DARK MODE TOGGLE ----
  function toggleTheme(){
    const isDark=document.body.classList.toggle('dark-mode');
    document.documentElement.classList.toggle('dark-mode');
    localStorage.setItem('theme',isDark?'dark':'light');
  }
  document.querySelectorAll('.dark-toggle').forEach(btn=>btn.addEventListener('click',toggleTheme));
  window.toggleTheme=toggleTheme;

  // ---- NAVBAR SCROLL ----
  const navbar=document.querySelector('.navbar');
  if(navbar){
    function checkScroll(){navbar.classList.toggle('scrolled',window.scrollY>40)}
    window.addEventListener('scroll',checkScroll,{passive:true});
    checkScroll();
  }

  // ---- HAMBURGER ----
  const hamburger=document.querySelector('.hamburger');
  const navMenu=document.querySelector('.nav-menu');
  if(hamburger&&navMenu){
    hamburger.addEventListener('click',()=>{
      hamburger.classList.toggle('active');
      navMenu.classList.toggle('active');
    });
    document.addEventListener('click',e=>{
      if(!e.target.closest('.navbar')){
        hamburger.classList.remove('active');
        navMenu.classList.remove('active');
      }
    });
    navMenu.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{
      hamburger.classList.remove('active');
      navMenu.classList.remove('active');
    }));
  }

  // ---- SCROLL REVEAL ----
  const reveals=document.querySelectorAll('.reveal');
  if(reveals.length){
    const obs=new IntersectionObserver((entries)=>{
      entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('visible');obs.unobserve(e.target)}});
    },{threshold:0.1,rootMargin:'0px 0px -40px 0px'});
    reveals.forEach(el=>{el.style.transitionDelay=(Array.from(reveals).indexOf(el)%3)*0.1+'s';obs.observe(el)});
  }

  // ---- COUNTER ANIMATION ----
  document.querySelectorAll('[data-count]').forEach(el=>{
    const obs=new IntersectionObserver(entries=>{
      entries.forEach(e=>{
        if(e.isIntersecting){
          const target=parseInt(el.dataset.count);
          let current=0;
          const step=Math.ceil(target/40);
          const timer=setInterval(()=>{current+=step;if(current>=target){current=target;clearInterval(timer)}el.textContent=current.toLocaleString()},30);
          obs.unobserve(el);
        }
      });
    },{threshold:0.5});
    obs.observe(el);
  });

  // ---- STEP WIZARD ----
  const wizard=document.querySelector('.wizard-container');
  if(wizard){
    let currentStep=0;
    const panels=wizard.querySelectorAll('.wizard-panel');
    const steps=wizard.querySelectorAll('.wizard-step');
    const fill=wizard.querySelector('.wizard-progress-fill');
    const totalSteps=panels.length;

    function updateWizard(){
      panels.forEach((p,i)=>p.classList.toggle('active',i===currentStep));
      steps.forEach((s,i)=>{
        s.classList.remove('active','completed');
        if(i===currentStep)s.classList.add('active');
        else if(i<currentStep)s.classList.add('completed');
      });
      if(fill){
        const pct=currentStep/(totalSteps-1)*100;
        fill.style.width=`calc(${pct}% - ${pct===100?0:0}px)`;
      }
    }

    function validateStep(idx){
      const panel=panels[idx];
      const inputs=panel.querySelectorAll('input[required],select[required]');
      let valid=true;
      inputs.forEach(inp=>{
        inp.style.borderColor='';
        if(!inp.value.trim()){inp.style.borderColor='#EF4444';valid=false}
      });
      return valid;
    }

    wizard.querySelectorAll('.wizard-next').forEach(btn=>btn.addEventListener('click',()=>{
      if(validateStep(currentStep)&&currentStep<totalSteps-1){currentStep++;updateWizard()}
    }));
    wizard.querySelectorAll('.wizard-prev').forEach(btn=>btn.addEventListener('click',()=>{
      if(currentStep>0){currentStep--;updateWizard()}
    }));

    updateWizard();
  }

  // ---- FAQ ACCORDION ----
  document.querySelectorAll('.faq-item').forEach(item=>{
    const btn=item.querySelector('.faq-question');
    if(btn) btn.addEventListener('click',()=>{
      const isActive=item.classList.contains('active');
      document.querySelectorAll('.faq-item').forEach(i=>i.classList.remove('active'));
      if(!isActive) item.classList.add('active');
    });
  });

  // ---- SMOOTH SCROLL ----
  document.querySelectorAll('a[href^="#"]').forEach(a=>{
    a.addEventListener('click',e=>{
      e.preventDefault();
      const t=document.querySelector(a.getAttribute('href'));
      if(t)t.scrollIntoView({behavior:'smooth',block:'start'});
    });
  });

  // ---- NEWSLETTER POPUP ----
  (function(){
    if(localStorage.getItem('newsletter_dismissed')) return;
    // Build popup
    const overlay=document.createElement('div');
    overlay.className='newsletter-overlay';
    overlay.innerHTML=`
      <div class="newsletter-popup">
        <div class="newsletter-header">
          <button class="newsletter-close" aria-label="Close"><i class="fas fa-times"></i></button>
          <div class="newsletter-header-icon"><i class="fas fa-bell"></i></div>
          <h3>Stay Updated</h3>
          <p>Subscribe to Pulse Bank newsletters for the latest rates, offers, and financial tips.</p>
        </div>
        <div class="newsletter-body">
          <form id="newsletterForm">
            <div class="form-group">
              <label for="nlName">Full Name</label>
              <input type="text" id="nlName" placeholder="John Smith" required>
            </div>
            <div class="form-group">
              <label for="nlEmail">Email Address</label>
              <input type="email" id="nlEmail" placeholder="john@example.com" required>
            </div>
            <button type="submit" class="newsletter-submit"><i class="fas fa-paper-plane"></i> Subscribe</button>
          </form>
        </div>
        <div class="newsletter-footer"><i class="fas fa-lock"></i> We respect your privacy. Unsubscribe anytime.</div>
      </div>
    `;
    document.body.appendChild(overlay);

    function closeNewsletter(){
      overlay.classList.remove('active');
      localStorage.setItem('newsletter_dismissed','1');
      setTimeout(()=>{if(overlay.parentNode) overlay.remove()},400);
    }

    // Show after 2.5s
    setTimeout(()=>overlay.classList.add('active'),2500);

    // Close handlers
    overlay.querySelector('.newsletter-close').addEventListener('click',closeNewsletter);
    overlay.addEventListener('click',e=>{if(e.target===overlay) closeNewsletter()});

    // Submit
    const form=overlay.querySelector('#newsletterForm');
    form.addEventListener('submit',e=>{
      e.preventDefault();
      const btn=form.querySelector('.newsletter-submit');
      btn.innerHTML='<i class="fas fa-check"></i> Subscribed!';
      btn.style.background='var(--accent)';
      btn.disabled=true;
      setTimeout(closeNewsletter,1500);
    });
  })();

});

// ---- UTILITIES (global) ----
function isLoggedIn(){return localStorage.getItem('token')!==null}
function getToken(){return localStorage.getItem('token')}
function redirectByRole(role){window.location.href=role==='admin'?'admin-dashboard.html':'dashboard.html'}
function openModal(id){document.getElementById(id)?.classList.add('active')}
function closeModal(id){document.getElementById(id)?.classList.remove('active')}
function logout(){localStorage.removeItem('token');localStorage.removeItem('user');window.location.href='login.html'}
