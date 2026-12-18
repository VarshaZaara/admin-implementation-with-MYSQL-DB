// Make helper globally accessible to home.js and other page scripts
window.observeDownwardOnly = (elements, options) => {
  const list = elements instanceof NodeList || Array.isArray(elements)
    ? Array.from(elements)
    : elements ? [elements] : [];

  if (list.length === 0) return;

  const observer = new IntersectionObserver((entries, obs) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting || entry.boundingClientRect.top < 0) {
        entry.target.classList.add('is-visible');
        obs.unobserve(entry.target);
      }
    });
  }, options);

  list.forEach((el) => observer.observe(el));
};

document.addEventListener('DOMContentLoaded', () => {
  const hamburgerBtn = document.getElementById('hamburgerBtn');
  const navLinks = document.querySelector('.nav-links');
  const dropdownToggle = document.querySelector('.nav-dropdown-toggle');
  const navDropdown = document.querySelector('.nav-dropdown');
  const menuItems = document.querySelectorAll('.nav-links a:not(.nav-dropdown-toggle)');


// Automatically set .active class on the current page's nav link
const currentPage = window.location.pathname.split('/').pop() || 'index.html';
const allNavLinks = document.querySelectorAll('.nav-links a');

allNavLinks.forEach((link) => {
  link.classList.remove('active');
  const linkHref = link.getAttribute('href');
  if (linkHref && linkHref.split('/').pop() === currentPage) {
    link.classList.add('active');
  }
});



  // 1. Mobile & Tablet Hamburger Toggle (< 992px)
  if (hamburgerBtn && navLinks) {
    hamburgerBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = navLinks.classList.toggle('open');
      hamburgerBtn.textContent = isOpen ? '✕' : '☰';
      if (!isOpen && navDropdown) {
        navDropdown.classList.remove('open');
      }
    });

    menuItems.forEach((link) => {
      link.addEventListener('click', () => {
        navLinks.classList.remove('open');
        hamburgerBtn.textContent = '☰';
        menuItems.forEach((item) => item.classList.remove('is-hovered'));
      });
    });

    document.addEventListener('click', (e) => {
      if (navLinks.classList.contains('open') && !navLinks.contains(e.target) && e.target !== hamburgerBtn) {
        navLinks.classList.remove('open');
        hamburgerBtn.textContent = '☰';
        if (navDropdown) navDropdown.classList.remove('open');
      }
    });
  }

  // 2. Mobile & Tablet Services Dropdown Accordion (< 992px)
  if (dropdownToggle && navDropdown) {
    dropdownToggle.addEventListener('click', (e) => {
      if (window.innerWidth < 992) {
        e.preventDefault();
        e.stopPropagation();
        const isOpen = navDropdown.classList.toggle('open');
        dropdownToggle.setAttribute('aria-expanded', isOpen);
      }
    });
  }

  // 3. Highlight Link Under Cursor or Finger (Mobile/Tablet Drawer)
  const highlightAtPoint = (x, y) => {
    if (!navLinks || !navLinks.classList.contains('open')) return;
    const el = document.elementFromPoint(x, y);
    const activeLink = el ? el.closest('.nav-links a') : null;

    menuItems.forEach((link) => link.classList.remove('is-hovered'));
    if (activeLink) {
      activeLink.classList.add('is-hovered');
    }
  };

  document.addEventListener('mousemove', (e) => highlightAtPoint(e.clientX, e.clientY));
  document.addEventListener('touchstart', (e) => {
    if (e.touches && e.touches.length > 0) highlightAtPoint(e.touches[0].clientX, e.touches[0].clientY);
  }, { passive: true });
  document.addEventListener('touchmove', (e) => {
    if (e.touches && e.touches.length > 0) highlightAtPoint(e.touches[0].clientX, e.touches[0].clientY);
  }, { passive: true });

  // 4. Redirect all Book Appointment / Book Now buttons to appointment.html
  document.querySelectorAll('.open-modal-btn, .book-redirect-btn').forEach((button) => {
    button.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const service = button.getAttribute('data-service');
      window.location.href = service
        ? `appointment.html?service=${encodeURIComponent(service)}`
        : 'appointment.html';
    });
  });


    const scrollTopBtn = document.getElementById("scrollTopBtn");
    if (!scrollTopBtn) return;

    window.addEventListener("scroll", () => {
      if (window.scrollY > 300) {
        scrollTopBtn.classList.add("show");
      } else {
        scrollTopBtn.classList.remove("show");
      }
    }, { passive: true });

    scrollTopBtn.addEventListener("click", () => {
      window.scrollTo({
        top: 0,
        behavior: "smooth"
      });
    });




    const whySection = document.querySelector(".why-choose-section, #why-us");
    if (!whySection) return;

    let lastScrollY = window.scrollY;

    const handleWhyScroll = () => {
      const currentScrollY = window.scrollY;
      const isScrollingDown = currentScrollY >= lastScrollY;
      lastScrollY = currentScrollY;

      const rect = whySection.getBoundingClientRect();
      // Reveal ONLY when scrolling down (top-to-bottom) into view
      if (isScrollingDown && rect.top <= window.innerHeight * 0.85 && rect.bottom >= 0) {
        whySection.classList.add("is-visible");
        window.removeEventListener("scroll", handleWhyScroll);
      }
    };

    window.addEventListener("scroll", handleWhyScroll, { passive: true });
    handleWhyScroll(); // Checks on initial load if already scrolled down



  });





























// document.addEventListener('DOMContentLoaded', () => {
//   const hamburgerBtn = document.getElementById('hamburgerBtn');
//   const navLinks = document.querySelector('.nav-links');
//   const dropdownToggle = document.querySelector('.nav-dropdown-toggle');
//   const navDropdown = document.querySelector('.nav-dropdown');
//   const menuItems = document.querySelectorAll('.nav-links a:not(.nav-dropdown-toggle)');

//   // 1. Mobile & Tablet Hamburger Toggle (< 992px)
//   if (hamburgerBtn && navLinks) {
//     hamburgerBtn.addEventListener('click', (e) => {
//       e.stopPropagation();
//       const isOpen = navLinks.classList.toggle('open');
//       hamburgerBtn.textContent = isOpen ? '✕' : '☰';
//       if (!isOpen && navDropdown) {
//         navDropdown.classList.remove('open');
//       }
//     });

//     menuItems.forEach((link) => {
//       link.addEventListener('click', () => {
//         navLinks.classList.remove('open');
//         hamburgerBtn.textContent = '☰';
//         menuItems.forEach((item) => item.classList.remove('is-hovered'));
//       });
//     });

//     // Close menu when tapping outside
//     document.addEventListener('click', (e) => {
//       if (navLinks.classList.contains('open') && !navLinks.contains(e.target) && e.target !== hamburgerBtn) {
//         navLinks.classList.remove('open');
//         hamburgerBtn.textContent = '☰';
//         if (navDropdown) navDropdown.classList.remove('open');
//       }
//     });
//   }

//   // 2. Mobile & Tablet Services Dropdown Accordion (< 992px)
//   if (dropdownToggle && navDropdown) {
//     dropdownToggle.addEventListener('click', (e) => {
//       if (window.innerWidth < 992) {
//         e.preventDefault();
//         e.stopPropagation();
//         const isOpen = navDropdown.classList.toggle('open');
//         dropdownToggle.setAttribute('aria-expanded', isOpen);
//       }
//     });
//   }

//   // 3. Highlight Link Under Cursor or Finger (Mobile/Tablet Drawer)
//   const highlightAtPoint = (x, y) => {
//     if (!navLinks || !navLinks.classList.contains('open')) return;
//     const el = document.elementFromPoint(x, y);
//     const activeLink = el ? el.closest('.nav-links a') : null;

//     menuItems.forEach((link) => link.classList.remove('is-hovered'));
//     if (activeLink) {
//       activeLink.classList.add('is-hovered');
//     }
//   };

//   document.addEventListener('mousemove', (e) => {
//     highlightAtPoint(e.clientX, e.clientY);
//   });

//   document.addEventListener('touchstart', (e) => {
//     if (e.touches && e.touches.length > 0) {
//       highlightAtPoint(e.touches[0].clientX, e.touches[0].clientY);
//     }
//   }, { passive: true });

//   document.addEventListener('touchmove', (e) => {
//     if (e.touches && e.touches.length > 0) {
//       highlightAtPoint(e.touches[0].clientX, e.touches[0].clientY);
//     }
//   }, { passive: true });

//   // Helper: Reveal ONLY when scrolling down; no re-trigger when scrolling up
//   const observeDownwardOnly = (elements, options) => {
//     const list = elements instanceof NodeList || Array.isArray(elements)
//       ? Array.from(elements)
//       : elements ? [elements] : [];

//     if (list.length === 0) return;

//     const observer = new IntersectionObserver((entries, obs) => {
//       entries.forEach((entry) => {
//         if (entry.isIntersecting || entry.boundingClientRect.top < 0) {
//           entry.target.classList.add('is-visible');
//           obs.unobserve(entry.target);
//         }
//       });
//     }, options);

//     list.forEach((el) => observer.observe(el));
//   };



//   // Redirect all Book Appointment / Book Now buttons to appointment.html
// document.querySelectorAll('.open-modal-btn, .book-redirect-btn').forEach((button) => {
//   button.addEventListener('click', (e) => {
//     e.preventDefault();
//     e.stopPropagation();
//     const service = button.getAttribute('data-service');
//     window.location.href = service
//       ? `appointment.html?service=${encodeURIComponent(service)}`
//       : 'appointment.html';
//   });
// });


// });