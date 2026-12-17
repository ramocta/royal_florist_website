@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async function () {
  const DATA_URL = @json(route('pelanggan.keranjang.data'));
  const URL_KERANJANG = @json($urlKeranjang);
  const CART_KEY = 'rf_cart';
  const BELI_LANGSUNG = @json($beliLangsung);
  const COURIER = 0;
  const CUSTOM = @json($customCheckout);
  const URL_CUSTOM = @json(route('custom-buket'));

  let subtotalProduk = 0;
  let cartItems = {};
  let adaMasalah = false;
  let jenisPengambilan = 'dikirim';
  let metodeBayar = @json($pilihBayar);

  const rp = angka => 'Rp ' + Number(angka).toLocaleString('id-ID');

  const productsContainer = document.getElementById('checkoutProducts');
  const subtotalElement = document.getElementById('subtotal');
  const shipElement = document.getElementById('ship');
  const totalElement = document.getElementById('total');
  const cta = document.getElementById('cta');
  const hint = document.getElementById('checkoutHint');
  const payOnline = document.getElementById('payOnline');
  const payToko = document.getElementById('payToko');

  function updateTotal() {
    const ongkir = jenisPengambilan === 'dikirim' ? COURIER : 0;
    shipElement.textContent = rp(ongkir);
    totalElement.textContent = rp(subtotalProduk + ongkir);
    subtotalElement.textContent = rp(subtotalProduk);
  }

  function refreshBayar() {
    const delivery = jenisPengambilan === 'dikirim';

    payOnline.style.display = delivery ? '' : 'none';
    payToko.style.display = delivery ? 'none' : '';
    document.getElementById('metodePembayaran').value = delivery ? metodeBayar : 'bayar_di_toko';

    let label, petunjuk;
    if (!delivery) {
      label = 'Lanjut Konfirmasi →';
      petunjuk = 'Pesanan akan dikonfirmasi untuk pembayaran langsung di toko.';
    } else if (metodeBayar === 'transfer_bank') {
      label = 'Lanjut Bayar Transfer →';
      petunjuk = 'Halaman berikutnya akan menampilkan nomor rekening toko dan tombol unggah bukti transfer.';
    } else {
      label = 'Lanjut Bayar QRIS →';
      petunjuk = 'Halaman berikutnya akan menampilkan kode QRIS dan tombol unggah bukti pembayaran.';
    }

    if (!cta.disabled) cta.textContent = label;
    hint.textContent = petunjuk;
  }

  function showEmptyCart(message) {
    productsContainer.innerHTML = '';
    const box = document.createElement('div');
    box.className = 'empty-cart';
    box.textContent = message;
    productsContainer.appendChild(box);

    subtotalProduk = 0;
    updateTotal();
    cta.disabled = true;
    cta.textContent = 'Keranjang Kosong';
  }

  function renderCustom() {
    productsContainer.innerHTML = '';

    if (!CUSTOM.tersedia) {
      const warn = document.createElement('div');
      warn.className = 'custom-warn';
      warn.append((CUSTOM.pesan || 'Buket custom tidak dapat dipesan.') + ' ');
      const link = document.createElement('a');
      link.href = URL_CUSTOM;
      link.textContent = 'Rancang ulang buket';
      warn.appendChild(link);
      productsContainer.appendChild(warn);
    }

    const item = document.createElement('div');
    item.className = 'checkout-product custom-item';

    if (CUSTOM.foto_url) {
      const img = document.createElement('img');
      img.src = CUSTOM.foto_url;
      img.alt = CUSTOM.nama;
      item.appendChild(img);
    }

    const info = document.createElement('div');
    info.className = 'product-info';

    const name = document.createElement('b');
    name.textContent = CUSTOM.nama;
    info.appendChild(name);

    const baris = (label, teks) => {
      if (!teks) return;
      const s = document.createElement('small');
      s.textContent = label + ': ' + teks;
      info.appendChild(s);
    };
    baris('Bunga', (CUSTOM.bunga || []).join(', '));
    baris('Wrapping', CUSTOM.wrapping);
    baris('Pita', CUSTOM.pita);
    baris('Kartu', CUSTOM.kartu);
    baris('Catatan', CUSTOM.catatan);

    const price = document.createElement('span');
    price.className = 'product-price';
    price.textContent = rp(CUSTOM.harga);

    item.appendChild(info);
    item.appendChild(price);
    productsContainer.appendChild(item);

    subtotalProduk = Number(CUSTOM.harga);
    updateTotal();

    if (CUSTOM.tersedia) {
      cta.disabled = false;
      refreshBayar();
    } else {
      cta.disabled = true;
      cta.textContent = 'Buket Tidak Tersedia';
    }
  }

  function masalahItem(product, quantity) {
    if (product.tersedia === false) return product.alasan || 'Produk tidak tersedia';
    if (product.pakai_stok && quantity > Number(product.stok)) {
      return 'Stok tersisa ' + Number(product.stok) + ', kurangi jumlah';
    }
    return null;
  }

  async function loadCart() {
    if (CUSTOM) {
      renderCustom();
      return;
    }

    try {
      if (BELI_LANGSUNG) {
        cartItems = { [BELI_LANGSUNG.id_product]: BELI_LANGSUNG.jumlah };
      } else {
        const savedCart = localStorage.getItem(CART_KEY);
        cartItems = savedCart ? JSON.parse(savedCart) : {};
      }

      if (!cartItems || typeof cartItems !== 'object' || Array.isArray(cartItems)) {
        cartItems = {};
      }

      const entries = Object.entries(cartItems)
        .filter(([id, qty]) => Number(id) > 0 && Number(qty) > 0);

      if (entries.length === 0) {
        showEmptyCart('Keranjang masih kosong. Silakan pilih produk terlebih dahulu.');
        return;
      }

      const ids = entries.map(([id]) => id);
      const params = new URLSearchParams();

      ids.forEach(id => params.append('ids[]', id));

      const response = await fetch(DATA_URL + '?' + params.toString(), {
        headers: { 'Accept': 'application/json' },
        cache: 'no-store'
      });

      if (!response.ok) {
        throw new Error('Gagal mengambil data produk dari server.');
      }

      const products = await response.json();

      if (!Array.isArray(products) || products.length === 0) {
        showEmptyCart('Produk dalam keranjang tidak ditemukan.');
        return;
      }

      productsContainer.innerHTML = '';
      subtotalProduk = 0;
      adaMasalah = false;

      const validItems = [];
      let jumlahMasalah = 0;
      const ditemukan = new Set();

      products.forEach(product => {
        const quantity = Number(cartItems[product.id] || 0);

        if (quantity <= 0) return;
        ditemukan.add(String(product.id));

        const price = Number(product.harga || 0);
        const totalItem = price * quantity;
        const msg = masalahItem(product, quantity);

        const item = document.createElement('div');
        item.className = 'checkout-product' + (msg ? ' off' : '');

        const info = document.createElement('div');
        info.className = 'product-info';

        const name = document.createElement('b');
        name.textContent = product.nama;

        const detail = document.createElement('small');
        detail.textContent = quantity + ' x ' + rp(price)
          + (BELI_LANGSUNG && BELI_LANGSUNG.wrapping ? ' · Wrapping ' + BELI_LANGSUNG.wrapping : '');

        info.appendChild(name);
        info.appendChild(detail);

        const priceElement = document.createElement('span');
        priceElement.className = 'product-price';

        if (msg) {
          jumlahMasalah++;
          const err = document.createElement('small');
          err.className = 'item-err';
          err.textContent = '⚠ ' + msg;
          info.appendChild(err);
          priceElement.textContent = '-';
        } else {
          subtotalProduk += totalItem;
          validItems.push({
            id_product: Number(product.id),
            jumlah: quantity
          });
          priceElement.textContent = rp(totalItem);
        }

        item.appendChild(info);
        item.appendChild(priceElement);

        productsContainer.appendChild(item);
      });

      ids.forEach(id => { if (!ditemukan.has(String(id))) jumlahMasalah++; });

      if (jumlahMasalah > 0) {
        adaMasalah = true;

        const warn = document.createElement('div');
        warn.className = 'stok-warn';
        warn.append(jumlahMasalah + ' item tidak tersedia atau stoknya kurang, sehingga checkout dikunci. ');
        const link = document.createElement('a');
        link.href = URL_KERANJANG;
        link.textContent = 'Kembali ke keranjang';
        warn.appendChild(link);
        productsContainer.prepend(warn);

        document.getElementById('cartItemsInput').value = JSON.stringify(validItems);
        updateTotal();
        cta.disabled = true;
        cta.textContent = 'Ada Item Bermasalah';
        refreshBayar();
        return;
      }

      if (validItems.length === 0) {
        showEmptyCart('Tidak ada produk valid di keranjang.');
        return;
      }

      document.getElementById('cartItemsInput').value = JSON.stringify(validItems);

      updateTotal();

      cta.disabled = false;
      refreshBayar();

    } catch (error) {
      console.error('Checkout error:', error);
      showEmptyCart('Gagal memuat keranjang. Silakan kembali ke halaman keranjang dan coba lagi.');
    }
  }

  document.querySelectorAll('.checkout-content .type[data-type]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.checkout-content .type[data-type]').forEach(button => {
        button.classList.remove('active');
        button.setAttribute('aria-pressed', 'false');
      });

      btn.classList.add('active');
      btn.setAttribute('aria-pressed', 'true');

      jenisPengambilan = btn.dataset.type;

      const delivery = jenisPengambilan === 'dikirim';

      document.getElementById('metodePesanan').value = jenisPengambilan;

      document.getElementById('addrCard').style.display =
        delivery ? '' : 'none';

      document.querySelectorAll('input[name="id_alamat"]').forEach(input => {
        input.required = delivery;
        input.disabled = !delivery;
      });

      updateTotal();
      refreshBayar();
    });
  });

  document.querySelectorAll('.checkout-content .pay-opt').forEach(btn => {
    btn.addEventListener('click', () => {
      metodeBayar = btn.dataset.pay;

      document.querySelectorAll('.checkout-content .pay-opt').forEach(button => {
        const aktif = button === btn;
        button.classList.toggle('active', aktif);
        button.setAttribute('aria-pressed', aktif ? 'true' : 'false');
      });

      refreshBayar();
    });
  });

  document.getElementById('checkoutForm').addEventListener('submit', function (event) {
    if (CUSTOM) {
      if (!CUSTOM.tersedia) {
        event.preventDefault();
        alert(CUSTOM.pesan || 'Buket custom tidak dapat dipesan.');
        return;
      }
    } else if (adaMasalah) {
      event.preventDefault();
      alert('Ada produk yang tidak tersedia atau stoknya kurang. Kembali ke keranjang untuk memperbaikinya.');
      return;
    } else if (Object.keys(cartItems).length === 0 || subtotalProduk <= 0) {
      event.preventDefault();
      alert('Keranjang masih kosong. Silakan pilih produk terlebih dahulu.');
      return;
    }

    if (jenisPengambilan === 'dikirim') {
      const selectedAddress = document.querySelector('input[name="id_alamat"]:checked');

      if (!selectedAddress) {
        event.preventDefault();
        alert('Silakan pilih alamat pengiriman terlebih dahulu.');
        return;
      }
    }
  });

  document.getElementById('showAddForm').addEventListener('click', () => {
    const form = document.getElementById('addAddressForm');
    form.classList.add('show');
    form.scrollIntoView({ behavior:'smooth', block:'center' });
  });

  document.querySelectorAll('[data-edit]').forEach(button => {
    button.addEventListener('click', () => {
      const form = document.getElementById('editForm' + button.dataset.edit);
      form.classList.toggle('show');

      if (form.classList.contains('show')) {
        form.scrollIntoView({ behavior:'smooth', block:'center' });
      }
    });
  });

  document.querySelectorAll('[data-close]').forEach(button => {
    button.addEventListener('click', () => {
      document.getElementById(button.dataset.close).classList.remove('show');
    });
  });

  // Kalau halaman dibuka lewat tombol Back, muat ulang supaya stok tidak basi
  window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });

  refreshBayar();
  await loadCart();
});
</script>
@endpush