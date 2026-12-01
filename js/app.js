// ===============================
// APP.JS - COMPRA VENTA
// ===============================

// ===============================
// CARRUSEL HERO ANIMADO
// ===============================
(() => {
  const hero = document.querySelector(".hero-section");
  if (!hero) return;

  const slides = [
    {
      image: "img/almacen_confianza.jpg",
      kicker: "COMPRA • VENDE • DESCUBRE",
      title: "Todo lo que buscas,",
      highlight: "en un solo lugar.",
      description: "Encuentra productos para tu día a día, descubre buenas oportunidades y compra de forma fácil en CompraVenta OMT."
    },
    {
      image: "img/garantia_confianza.jpg",
      kicker: "TU PRÓXIMO HALLAZGO TE ESPERA",
      title: "Buenas oportunidades",
      highlight: "a un clic de distancia.",
      description: "Explora diferentes productos, compara lo que te gusta y encuentra eso que estabas buscando."
    },
    {
      image: "https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=1800&q=85",
      kicker: "HAZ CRECER TUS IDEAS",
      title: "Vende lo que tienes,",
      highlight: "llega a más personas.",
      description: "Publica tus artículos y conecta con compradores que buscan nuevas opciones."
    }
  ];

  const dots = Array.from(hero.querySelectorAll(".slider-dots .dot"));
  const title = hero.querySelector(".hero-title");
  const highlight = hero.querySelector("[data-hero-highlight]");
  const kicker = hero.querySelector("[data-hero-kicker]");
  const description = hero.querySelector("[data-hero-description]");
  const counter = hero.querySelector("[data-hero-current]");
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  let current = 0;
  let timer = null;

  function showSlide(index) {
    current = (index + slides.length) % slides.length;
    const slide = slides[current];

    hero.classList.add("is-changing");
    hero.style.setProperty("--hero-image", `url("${slide.image}")`);
    title.firstChild.textContent = slide.title;
    highlight.textContent = slide.highlight;
    kicker.textContent = slide.kicker;
    description.textContent = slide.description;
    if (counter) counter.textContent = String(current + 1).padStart(2, "0");

    dots.forEach((dot, i) => {
      dot.classList.toggle("active", i === current);
      dot.setAttribute("aria-pressed", i === current ? "true" : "false");
    });

    window.setTimeout(() => hero.classList.remove("is-changing"), reduceMotion ? 0 : 650);
  }

  function stopAutoplay() {
    if (timer) window.clearInterval(timer);
    timer = null;
  }

  function startAutoplay() {
    stopAutoplay();
    if (!reduceMotion && !document.hidden) {
      timer = window.setInterval(() => showSlide(current + 1), 5500);
    }
  }

  hero.querySelector(".hero-control.right")?.addEventListener("click", () => {
    showSlide(current + 1);
    startAutoplay();
  });

  hero.querySelector(".hero-control.left")?.addEventListener("click", () => {
    showSlide(current - 1);
    startAutoplay();
  });

  dots.forEach((dot, index) => dot.addEventListener("click", () => {
    showSlide(index);
    startAutoplay();
  }));

  hero.addEventListener("mouseenter", stopAutoplay);
  hero.addEventListener("mouseleave", startAutoplay);
  hero.addEventListener("focusin", stopAutoplay);
  hero.addEventListener("focusout", startAutoplay);
  document.addEventListener("visibilitychange", () => document.hidden ? stopAutoplay() : startAutoplay());

  showSlide(0);
  startAutoplay();
})();

// ===============================
// FAVORITOS PRODUCTOS
// ===============================

const favorites = document.querySelectorAll(".favorite");

favorites.forEach(button => {
  button.addEventListener("click", () => {
    const icon = button.querySelector("i");
    if (icon) {
      icon.classList.toggle("bi-heart");
      icon.classList.toggle("bi-heart-fill");
    }
    button.classList.toggle("liked");
    if (window.OMTNotificar) {
      window.OMTNotificar(button.classList.contains("liked") ? "Producto guardado en favoritos." : "Producto eliminado de favoritos.", "info");
    }
  });
});

// ===============================
/* BUSCADOR DE PRODUCTOS */
const buscador = document.getElementById("buscador");
const tarjetasProducto = Array.from(document.querySelectorAll(".producto"));
const sinResultados = document.getElementById("sinResultados");

function normalizarTexto(valor) {
  return String(valor || "")
    .toLocaleLowerCase("es")
    .normalize("NFD")
    .replace(/[\\u0300-\\u036f]/g, "")
    .trim();
}

function aplicarBusquedaProductos() {
  const consulta = normalizarTexto(buscador?.value);
  const terminos = consulta.split(/\\s+/).filter(Boolean);
  let visibles = 0;

  tarjetasProducto.forEach(tarjeta => {
    const contenido = normalizarTexto(
      tarjeta.dataset.busqueda ||
      [tarjeta.dataset.nombre, tarjeta.dataset.categoria, tarjeta.textContent].join(" ")
    );
    const coincide = terminos.every(termino => contenido.includes(termino));
    if (tarjeta.parentElement) tarjeta.parentElement.hidden = !coincide;
    if (coincide) visibles++;
  });

  if (sinResultados) {
    sinResultados.style.display = consulta && visibles === 0 ? "block" : "none";
  }
}

buscador?.addEventListener("input", aplicarBusquedaProductos);
if (tarjetasProducto.length) aplicarBusquedaProductos();

// Se elimina la animación de entrada que competía con el efecto hover de las tarjetas.

// ===============================
// AÑO AUTOMÁTICO FOOTER
// ===============================

const year = new Date().getFullYear();
const footerText = document.querySelector(".footer-bottom p");

if (footerText) {
  footerText.innerHTML = `© ${year} COMPRAVENTA. Todos los derechos reservados por OMT.`;
}



// ===============================
// ACTUALIZAR CONTADOR DE CARRITO EN INDEX
// ===============================
function actualizarContadorIndex() {
  const cartCount = document.getElementById('cart-count');
  if (cartCount) {
    let carrito = JSON.parse(localStorage.getItem('carrito')) || [];
    let totalItems = carrito.reduce((sum, item) => sum + item.cantidad, 0);
    cartCount.textContent = totalItems;
  }
}

// Ejecutar al cargar la página
document.addEventListener('DOMContentLoaded', actualizarContadorIndex);

// ===============================
// NAVEGACIÓN DIRECTA DESDE TARJETAS DE PRODUCTO
// ===============================
document.querySelectorAll(".product-card[data-product-url]").forEach(card => {
  card.addEventListener("click", event => {
    if (event.target.closest("a, button, input, select, textarea, label")) return;
    window.location.href = card.dataset.productUrl;
  });

  card.addEventListener("keydown", event => {
    if (event.target !== card || !["Enter", " "].includes(event.key)) return;
    event.preventDefault();
    window.location.href = card.dataset.productUrl;
  });
});
