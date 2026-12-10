<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Produk Pinera 57</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Montserrat:wght@700;800;900&display=swap" rel="stylesheet">
  <style>
    :root{
      --bg:#f5f2e8;
      --ink:#1d2a1f;
      --muted:#4f5f53;
      --brand:#1f6f43;
      --brand-2:#144a2e;
      --card:#ffffff;
      --ring:#d8c9a3;
      --accent:#ffb86c;
      --danger:#b2472d;
      --shadow:0 14px 30px rgba(14,35,22,.12);
    }
    *{box-sizing:border-box}
    body{
      margin:0;
      font-family:'Poppins',sans-serif;
      color:var(--ink);
      background:
        radial-gradient(circle at 12% 8%, rgba(255,184,108,.25), transparent 33%),
        radial-gradient(circle at 88% 18%, rgba(31,111,67,.2), transparent 38%),
        var(--bg);
      min-height:100vh;
    }
    .topbar{
      position:sticky;top:0;z-index:10;
      backdrop-filter: blur(10px);
      background:rgba(245,242,232,.82);
      border-bottom:1px solid rgba(31,111,67,.16);
    }
    .topbar-wrap,
    .container{max-width:1120px;margin:0 auto;padding:0 1rem}
    .topbar-wrap{display:flex;align-items:center;justify-content:space-between;padding:1rem}
    .brand{
      font-family:'Montserrat',sans-serif;
      font-weight:900;
      letter-spacing:.3px;
      color:var(--brand-2);
      text-decoration:none;
      font-size:1.05rem;
    }
    .actions{display:flex;gap:.7rem;align-items:center}
    .checkout-wrap{position:relative;display:inline-flex}
    .cart-badge{
      position:absolute;
      top:-7px;
      right:-7px;
      min-width:20px;
      height:20px;
      padding:0 6px;
      border-radius:999px;
      background:#df3f2f;
      color:#fff;
      font-size:.72rem;
      font-weight:800;
      display:inline-flex;
      align-items:center;
      justify-content:center;
      border:2px solid #fff;
      line-height:1;
    }
    .cart-badge.hidden{display:none}
    .btn{
      text-decoration:none;
      border-radius:999px;
      padding:.66rem 1rem;
      font-weight:700;
      font-size:.86rem;
      border:1px solid transparent;
      transition:.2s ease;
      display:inline-flex;align-items:center;justify-content:center;
    }
    .btn-outline{border-color:var(--brand);color:var(--brand);background:#fff}
    .btn-outline:hover{transform:translateY(-1px);box-shadow:var(--shadow)}
    .btn-main{background:var(--brand);color:#fff}
    .btn-main:hover{background:var(--brand-2);transform:translateY(-1px)}

    .hero{padding:2.3rem 0 1rem}
    h1{
      margin:0;
      font-family:'Montserrat',sans-serif;
      font-size:clamp(1.7rem,4vw,2.8rem);
      line-height:1.08;
      color:var(--brand-2);
    }
    .sub{margin:.75rem 0 0;color:var(--muted);max-width:64ch}

    .mini-cart{
      background:#fff;
      border:1px solid rgba(20,74,46,.12);
      border-radius:16px;
      box-shadow:var(--shadow);
      padding:1rem;
      margin:.2rem 0 1.2rem;
    }
    .mini-cart-head{display:flex;align-items:center;justify-content:space-between;gap:.6rem}
    .mini-cart-title{margin:0;font-size:.98rem;font-weight:800;color:var(--brand-2)}
    .mini-cart-clear{
      border:0;background:transparent;color:var(--danger);font-size:.78rem;font-weight:700;
      cursor:pointer;padding:.2rem .1rem;
    }
    .mini-cart-items{display:flex;flex-direction:column;gap:.6rem;margin-top:.75rem}
    .mini-cart-empty{
      margin:.2rem 0 0;
      font-size:.86rem;
      color:var(--muted);
      background:#f9fbf8;
      border:1px dashed #d6e4da;
      border-radius:12px;
      padding:.8rem;
      text-align:center;
    }
    .mini-item{
      display:grid;
      grid-template-columns:minmax(0,1fr) auto;
      gap:.45rem .8rem;
      border:1px solid #e6efe9;
      border-radius:12px;
      padding:.62rem;
      background:#fff;
    }
    .mini-item-name{font-size:.84rem;font-weight:700;line-height:1.35}
    .mini-item-sub{font-size:.78rem;color:var(--muted)}
    .mini-item-total{font-size:.82rem;font-weight:800;color:var(--brand-2);align-self:start}
    .mini-item-actions{display:flex;align-items:center;gap:.35rem;grid-column:1 / span 2}
    .mini-qty-btn,.mini-remove-btn{
      appearance:none;border:1px solid #cfe1d5;border-radius:8px;background:#f4faf6;color:var(--brand-2);
      font-size:.78rem;font-weight:700;height:28px;min-width:28px;cursor:pointer;
    }
    .mini-remove-btn{padding:0 .5rem;background:#fff;color:var(--danger);border-color:#f2ceca}
    .mini-qty{font-size:.8rem;font-weight:700;min-width:22px;text-align:center}
    .mini-cart-foot{
      margin-top:.85rem;
      border-top:1px solid #e7efe9;
      padding-top:.75rem;
      display:flex;
      flex-wrap:wrap;
      gap:.6rem;
      align-items:center;
      justify-content:space-between;
    }
    .mini-subtotal{font-size:.84rem;color:var(--muted)}
    .mini-subtotal strong{display:block;font-size:1rem;color:var(--brand-2)}
    .mini-cart-cta{display:flex;gap:.45rem;flex-wrap:wrap}
    .mini-cart-cta .btn{font-size:.78rem;padding:.55rem .78rem}

    .grid{
      display:grid;
      grid-template-columns:repeat(3,minmax(0,1fr));
      gap:1rem;
      padding:1.3rem 0 2.2rem;
    }
    .card{
      background:var(--card);
      border:1px solid rgba(20,74,46,.1);
      border-radius:18px;
      overflow:hidden;
      box-shadow:var(--shadow);
      display:flex;
      flex-direction:column;
    }
    .thumb{background:#f1f5ef;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center}
    .thumb img{width:100%;height:100%;object-fit:cover;display:block}
    .thumb-fallback{font-size:2rem;color:#8ca798}
    .body{padding:1rem;display:flex;flex-direction:column;gap:.65rem;flex:1}
    .name{font-size:1.02rem;font-weight:700;line-height:1.35;margin:0}
    .desc{margin:0;color:var(--muted);font-size:.9rem;line-height:1.5;min-height:2.8em}
    .meta{display:flex;gap:.5rem;flex-wrap:wrap}
    .badge{font-size:.74rem;font-weight:700;padding:.28rem .6rem;border-radius:999px;background:#eef8f1;color:var(--brand-2);border:1px solid #d5eadc}
    .badge.out{background:#fff4f1;color:var(--danger);border-color:#ffd7ce}
    .price-wrap{margin-top:auto;display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
    .price{font-size:1.12rem;font-weight:800;color:var(--brand-2)}
    .strike{font-size:.86rem;color:#8b8e85;text-decoration:line-through}
    .cta-row{display:flex;gap:.55rem;margin-top:.55rem}
    .btn-card{
      appearance:none;border:0;border-radius:10px;padding:.6rem .7rem;
      font-size:.82rem;font-weight:700;cursor:pointer;transition:.18s ease;
      flex:1;
    }
    .btn-card.add{background:#edf7f1;color:var(--brand-2);border:1px solid #cbe4d4}
    .btn-card.buy{background:var(--brand);color:#fff}
    .btn-card:hover{transform:translateY(-1px)}
    .toast{
      position:fixed;left:50%;bottom:20px;transform:translateX(-50%) translateY(20px);
      background:#1a3021;color:#fff;border-radius:999px;padding:.6rem .95rem;
      font-size:.82rem;font-weight:600;opacity:0;pointer-events:none;transition:.2s ease;z-index:40;
      box-shadow:0 10px 22px rgba(0,0,0,.2);
    }
    .toast.show{opacity:1;transform:translateX(-50%) translateY(0)}

    .empty{
      background:#fff;
      border:1px dashed var(--ring);
      border-radius:16px;
      padding:1.3rem;
      color:var(--muted);
      font-weight:600;
      text-align:center;
      margin:1rem 0 2rem;
    }
    .footer-note{padding:0 0 2.1rem;color:var(--muted);font-size:.9rem}

    @media (max-width:980px){
      .grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    }
    @media (max-width:640px){
      .topbar-wrap{padding:.8rem 1rem}
      .actions .btn{padding:.56rem .86rem;font-size:.8rem}
      .mini-cart{padding:.86rem}
      .mini-cart-cta{width:100%}
      .mini-cart-cta .btn{flex:1}
      .grid{grid-template-columns:1fr;gap:.9rem}
      .hero{padding:1.5rem 0 .6rem}
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-wrap">
      <a class="brand" href="{{ route('home') }}">PINERA57 • PRODUK</a>
      <div class="actions">
        <a class="btn btn-outline" href="{{ route('home') }}">Kembali</a>
        <span class="checkout-wrap">
          <a class="btn btn-main" href="{{ route('checkout.index') }}">Checkout</a>
          <span id="cart-badge" class="cart-badge hidden">0</span>
        </span>
      </div>
    </div>
  </header>

  <main class="container">
    <section class="hero">
      <h1>Produk Aktif Dari Database</h1>
      <p class="sub">Daftar di bawah ini otomatis mengambil data produk yang aktif di database. Jika produk di admin diubah, halaman ini ikut berubah.</p>
    </section>

    <section class="mini-cart" aria-label="Ringkasan keranjang">
      <div class="mini-cart-head">
        <h2 class="mini-cart-title">Keranjang Ringkas</h2>
        <button id="mini-cart-clear" class="mini-cart-clear" type="button" onclick="clearMiniCart()">Kosongkan</button>
      </div>
      <div id="mini-cart-items" class="mini-cart-items"></div>
      <div class="mini-cart-foot">
        <div class="mini-subtotal">Subtotal <strong id="mini-cart-subtotal">Rp 0</strong></div>
        <div class="mini-cart-cta">
          <a class="btn btn-outline" href="{{ route('cart.index') }}">Lihat Keranjang</a>
          <a class="btn btn-main" href="{{ route('checkout.index') }}">Checkout</a>
        </div>
      </div>
    </section>

    @if($products->isEmpty())
      <div class="empty">Belum ada produk aktif yang bisa ditampilkan.</div>
    @else
      <section class="grid">
        @foreach($products as $product)
          @php
            $imageUrl = $product->image_url;
            if (is_string($imageUrl)) {
                if (preg_match('#^(?:https?:)?//[^/]+(/uploads/.+)$#i', $imageUrl, $matches)) {
                    $imageUrl = $matches[1];
                } elseif (preg_match('#^(?:https?:)?//[^/]+(/storage/.+)$#i', $imageUrl, $matches)) {
                    $imageUrl = '/uploads/' . ltrim(substr($matches[1], strlen('/storage/')), '/');
                }
            }
          @endphp
          <article class="card" data-product-id="{{ $product->id }}" data-product-name="{{ $product->name }}" data-product-price="{{ (int)$product->price }}">
            <div class="thumb">
              @if(!empty($imageUrl))
                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy"
                     onerror="this.onerror=null;this.style.display='none';this.parentElement.insertAdjacentHTML('beforeend','<div class=&quot;thumb-fallback&quot;>📦</div>')">
              @else
                <div class="thumb-fallback">📦</div>
              @endif
            </div>
            <div class="body">
              <h2 class="name">{{ $product->name }}</h2>
              <p class="desc">{{ $product->short_description ?? $product->description ?? 'Tanpa deskripsi.' }}</p>
              <div class="meta">
                @if((int)$product->stock > 0)
                  <span class="badge">Stok: {{ (int)$product->stock }}</span>
                @else
                  <span class="badge out">Stok Habis</span>
                @endif
                @if(!empty($product->sku))
                  <span class="badge">SKU: {{ $product->sku }}</span>
                @endif
              </div>
              <div class="price-wrap">
                <span class="price">Rp {{ number_format((int)$product->price, 0, ',', '.') }}</span>
                @if(!is_null($product->sale_price))
                  <span class="strike">Rp {{ number_format((int)$product->sale_price, 0, ',', '.') }}</span>
                @endif
              </div>
              @if((int)$product->stock > 0)
                <div class="cta-row">
                  <button class="btn-card add" type="button" onclick="addProductToCart(this)">+ Keranjang</button>
                  <button class="btn-card buy" type="button" onclick="buyProductNow(this)">Beli Sekarang</button>
                </div>
              @endif
            </div>
          </article>
        @endforeach
      </section>
    @endif

    <p class="footer-note">Sumber data: tabel products (filter: is_active = true).</p>
  </main>

  <div id="toast" class="toast" aria-live="polite"></div>

  <script>
    const CART_STORAGE_KEY = 'pinera57_cart';

    function formatRupiah(value) {
      return 'Rp ' + (Number(value) || 0).toLocaleString('id-ID');
    }

    function readCart() {
      try {
        const raw = localStorage.getItem(CART_STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed : [];
      } catch (e) {
        return [];
      }
    }

    function writeCart(items) {
      localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(items));
      renderCartBadge(items);
      renderMiniCart(items);
    }

    function getCartCount(items) {
      return items.reduce((sum, item) => sum + (Number(item.qty) || 0), 0);
    }

    function renderCartBadge(items) {
      const badge = document.getElementById('cart-badge');
      if (!badge) return;
      const count = getCartCount(Array.isArray(items) ? items : []);
      badge.textContent = String(count);
      badge.classList.toggle('hidden', count <= 0);
    }

    function showToast(message) {
      const toast = document.getElementById('toast');
      if (!toast) return;
      toast.textContent = message;
      toast.classList.add('show');
      clearTimeout(showToast._timer);
      showToast._timer = setTimeout(() => toast.classList.remove('show'), 2200);
    }

    function clearMiniCart() {
      writeCart([]);
      showToast('Keranjang dikosongkan');
    }

    function changeMiniCartQty(productId, delta) {
      const id = String(productId || '');
      if (!id) return;
      const cart = readCart();
      const idx = cart.findIndex((item) => String(item.id || item.name) === id);
      if (idx === -1) return;

      cart[idx].qty = (Number(cart[idx].qty) || 1) + Number(delta || 0);
      if (cart[idx].qty <= 0) {
        cart.splice(idx, 1);
      }

      writeCart(cart);
    }

    function removeMiniCartItem(productId) {
      const id = String(productId || '');
      if (!id) return;
      const cart = readCart().filter((item) => String(item.id || item.name) !== id);
      writeCart(cart);
      showToast('Produk dihapus dari keranjang');
    }

    function renderMiniCart(items) {
      const wrap = document.getElementById('mini-cart-items');
      const subtotalEl = document.getElementById('mini-cart-subtotal');
      const clearBtn = document.getElementById('mini-cart-clear');
      if (!wrap || !subtotalEl || !clearBtn) return;

      const list = Array.isArray(items) ? items : [];
      const subtotal = list.reduce((sum, item) => sum + ((Number(item.price) || 0) * (Number(item.qty) || 0)), 0);
      subtotalEl.textContent = formatRupiah(subtotal);
      clearBtn.style.visibility = list.length ? 'visible' : 'hidden';

      if (!list.length) {
        wrap.innerHTML = '<p class="mini-cart-empty">Keranjang masih kosong. Tambahkan produk dari daftar di bawah.</p>';
        return;
      }

      wrap.innerHTML = list.map((item) => {
        const id = String(item.id || item.name || '');
        const name = String(item.name || 'Produk');
        const qty = Math.max(1, Number(item.qty) || 1);
        const price = Number(item.price) || 0;
        const total = price * qty;
        const safeName = name
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
        const idArg = JSON.stringify(id).replace(/"/g, '&quot;');
        return '<article class="mini-item">'
          + '<div>'
          + '<div class="mini-item-name">' + safeName + '</div>'
          + '<div class="mini-item-sub">' + formatRupiah(price) + ' per item</div>'
          + '</div>'
          + '<div class="mini-item-total">' + formatRupiah(total) + '</div>'
          + '<div class="mini-item-actions">'
          + '<button class="mini-qty-btn" type="button" onclick="changeMiniCartQty(' + idArg + ', -1)">−</button>'
          + '<span class="mini-qty">' + qty + '</span>'
          + '<button class="mini-qty-btn" type="button" onclick="changeMiniCartQty(' + idArg + ', 1)">+</button>'
          + '<button class="mini-remove-btn" type="button" onclick="removeMiniCartItem(' + idArg + ')">Hapus</button>'
          + '</div>'
          + '</article>';
      }).join('');
    }

    function getProductDataFromButton(buttonEl) {
      const card = buttonEl.closest('.card');
      if (!card) return null;
      return {
        id: String(card.dataset.productId || ''),
        name: String(card.dataset.productName || 'Produk'),
        price: Number(card.dataset.productPrice || 0) || 0,
      };
    }

    function addProductToCart(buttonEl) {
      const product = getProductDataFromButton(buttonEl);
      if (!product || !product.id) return;

      const cart = readCart();
      const idx = cart.findIndex((item) => String(item.id || item.name) === product.id);

      if (idx > -1) {
        cart[idx].qty = (Number(cart[idx].qty) || 1) + 1;
      } else {
        cart.push({
          id: product.id,
          name: product.name,
          price: product.price,
          qty: 1,
        });
      }

      writeCart(cart);
      showToast('Produk ditambahkan ke keranjang');
    }

    function buyProductNow(buttonEl) {
      const waNumber = '62881080577782';
      const waMessage = 'Saya mau beli PINERA57, bagaimana caranya ?';
      const waUrl = 'https://wa.me/' + waNumber + '?text=' + encodeURIComponent(waMessage);
      window.open(waUrl, '_blank', 'noopener');
    }

    window.addEventListener('storage', (event) => {
      if (event.key !== CART_STORAGE_KEY) return;
      const latest = readCart();
      renderCartBadge(latest);
      renderMiniCart(latest);
    });

    const initialCart = readCart();
    renderCartBadge(initialCart);
    renderMiniCart(initialCart);
  </script>
</body>
</html>
