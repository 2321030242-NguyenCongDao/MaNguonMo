<?php /* Chỉ đường + tính chi phí. Được include trong place.php, dùng lại biến `map` và `pos`. */ ?>
<style>
.trip{background:#fff;border:1px solid #ddd;border-radius:8px;padding:14px;margin:16px 0}
.trip h2{margin-top:0;font-size:1.2em}
.trip .row{display:flex;flex-wrap:wrap;gap:8px}
.trip .row input{flex:1;min-width:200px}
.trip .fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:12px 0}
.trip .fields label{display:flex;flex-direction:column;gap:5px}
.trip .fields label[hidden]{display:none}
.trip .hint{color:#666;font-size:.9em}
#dir-results{list-style:none;padding:0;margin:8px 0}
#dir-results button{width:100%;text-align:left;background:#e0f2f1;color:#222;margin-top:5px}
#dir-steps{max-height:300px;overflow-y:auto;line-height:1.7}
#cost-out{border-collapse:collapse;width:100%}
#cost-out td{padding:7px 0;border-bottom:1px solid #eee}
#cost-out td:last-child{text-align:right}
</style>

<div class="trip">
  <h2>Chỉ đường đến đây</h2>
  <div class="row">
    <input id="dir-q" placeholder="Nhập điểm xuất phát, vd: Ga Hà Nội">
    <button type="button" id="dir-search">Tìm</button>
    <button type="button" id="dir-gps">Vị trí của tôi</button>
  </div>
  <p class="hint">Hoặc bấm trực tiếp lên bản đồ để chọn điểm xuất phát.</p>
  <ul id="dir-results"></ul>
  <p id="dir-status" role="status"></p>
  <ol id="dir-steps"></ol>
  <p><a id="dir-google" target="_blank" rel="noopener"
        href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= (float)$p['latitude'] ?>,<?= (float)$p['longitude'] ?>">Mở trong Google Maps</a></p>
</div>

<div class="trip">
  <h2>Tính chi phí chuyến đi</h2>
  <div class="fields" id="cost-form">
    <label>Phương tiện
      <select id="c-vehicle">
        <option value="bike">Xe máy</option>
        <option value="car">Ô tô</option>
        <option value="taxi">Taxi / xe công nghệ</option>
      </select></label>
    <label>Quãng đường một chiều (km) <input id="c-km" type="number" min="0" step="any" value="0"></label>
    <label data-for="bike car">Tiêu hao (lít/100 km) <input id="c-use" type="number" min="0" step="any" value="2"></label>
    <label data-for="bike car">Giá xăng (đ/lít) <input id="c-fuel" type="number" min="0" step="any" value="22000"></label>
    <label data-for="taxi" hidden>Giá cước (đ/km) <input id="c-rate" type="number" min="0" step="any" value="15000"></label>
    <label>Phí cầu đường, gửi xe (tổng, đ) <input id="c-toll" type="number" min="0" step="any" value="0"></label>
    <label>Số người <input id="c-people" type="number" min="1" step="1" value="1"></label>
    <label>Số ngày <input id="c-days" type="number" min="1" step="1" value="1"></label>
    <label>Ăn uống (đ/người/ngày) <input id="c-food" type="number" min="0" step="any" value="200000"></label>
    <label>Vé tham quan (đ/người) <input id="c-ticket" type="number" min="0" step="any" value="0"></label>
    <label>Số phòng <input id="c-rooms" type="number" min="0" step="1" value="1"></label>
    <label>Giá phòng (đ/phòng/đêm) <input id="c-hotel" type="number" min="0" step="any" value="500000"></label>
  </div>
  <label><input id="c-round" type="checkbox" checked> Tính cả lượt về</label>
  <table id="cost-out"></table>
  <p class="hint">Số tiền chỉ là ước tính, bạn sửa các đơn giá cho đúng thực tế. Số đêm = số ngày − 1.</p>
</div>

<script>
(() => {
  const $id = x => document.getElementById(x);
  const status = $id('dir-status'), steps = $id('dir-steps'), results = $id('dir-results');
  let start = null, line = null, request = 0;

  const turn = {left:'Rẽ trái', right:'Rẽ phải', 'slight left':'Chếch sang trái', 'slight right':'Chếch sang phải',
    'sharp left':'Ngoặt trái', 'sharp right':'Ngoặt phải', straight:'Đi thẳng', uturn:'Quay đầu'};
  function describe(s) {
    const m = s.maneuver, road = s.name ? ' vào ' + s.name : '', dir = turn[m.modifier] || 'Đi tiếp';
    switch (m.type) {
      case 'depart': return 'Xuất phát' + (s.name ? ' từ ' + s.name : '');
      case 'arrive': return 'Đến nơi';
      case 'roundabout': case 'rotary': return 'Vào vòng xuyến' + (m.exit ? ', ra ở lối thứ ' + m.exit : '') + road;
      case 'merge': return 'Nhập làn' + road;
      case 'on ramp': return 'Đi vào đường dẫn' + road;
      case 'off ramp': return 'Đi theo lối ra' + road;
      case 'fork': return 'Tại ngã ba, ' + dir.toLowerCase() + road;
      default: return dir + road;
    }
  }
  const fmtDist = m => m < 1000 ? Math.round(m) + ' m' : (m / 1000).toFixed(1) + ' km';
  const fmtTime = s => { const t = Math.round(s / 60); return t < 60 ? t + ' phút' : Math.floor(t / 60) + ' giờ ' + (t % 60) + ' phút'; };

  async function route(lat, lng) {
    const mine = ++request;
    if (start) start.setLatLng([lat, lng]);
    else start = L.circleMarker([lat, lng], {radius: 8, color: '#c62828', fillOpacity: .8}).addTo(map);
    if (line) { line.remove(); line = null; }
    steps.textContent = ''; results.textContent = '';
    $id('dir-google').href = 'https://www.google.com/maps/dir/?api=1&origin=' + lat + ',' + lng + '&destination=' + pos[0] + ',' + pos[1];
    status.textContent = 'Đang tìm đường...';
    try {
      const res = await fetch(`https://routing.openstreetmap.de/routed-car/route/v1/driving/${lng},${lat};${pos[1]},${pos[0]}?overview=full&geometries=geojson&steps=true`,
                              {signal: AbortSignal.timeout(15000)});
      const data = await res.json();
      if (mine !== request) return;
      if (data.code === 'NoRoute' || data.code === 'NoSegment') { status.textContent = 'Không có đường bộ nối hai điểm này. Hãy chọn điểm khác.'; return; }
      if (!res.ok || data.code !== 'Ok') throw new Error(data.code);
      const r = data.routes[0];
      line = L.geoJSON(r.geometry, {style: {color: '#1565c0', weight: 5}, interactive: false}).addTo(map);
      map.fitBounds(line.getBounds(), {padding: [30, 30]});
      status.textContent = `Quãng đường: ${fmtDist(r.distance)} · Thời gian dự kiến (ô tô): ${fmtTime(r.duration)}`;
      for (const s of r.legs[0].steps) {
        const li = document.createElement('li');
        li.textContent = describe(s) + (s.distance > 0 ? ` (${fmtDist(s.distance)})` : '');
        steps.appendChild(li);
      }
      $id('c-km').value = (r.distance / 1000).toFixed(1);
      calc();
    } catch (err) {
      if (mine === request) status.textContent = 'Không tải được chỉ đường. Thử lại sau hoặc dùng link Google Maps bên dưới.';
    }
  }

  async function search() {
    const q = $id('dir-q').value.trim();
    if (!q) return;
    results.textContent = ''; status.textContent = 'Đang tìm...';
    try {
      const res = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=5&accept-language=vi&q=' + encodeURIComponent(q),
                              {signal: AbortSignal.timeout(15000)});
      if (!res.ok) throw new Error(res.status);
      const list = await res.json();
      status.textContent = list.length ? 'Chọn điểm xuất phát:' : 'Không tìm thấy, thử tên khác.';
      for (const it of list) {
        const b = document.createElement('button');
        b.type = 'button'; b.textContent = it.display_name;
        b.onclick = () => route(+it.lat, +it.lon);
        const li = document.createElement('li'); li.appendChild(b); results.appendChild(li);
      }
    } catch (err) { status.textContent = 'Không tìm kiếm được, kiểm tra mạng rồi thử lại.'; }
  }

  $id('dir-search').onclick = search;
  $id('dir-q').addEventListener('keydown', e => { if (e.key === 'Enter') search(); });
  $id('dir-gps').onclick = () => {
    if (!navigator.geolocation || !window.isSecureContext) { status.textContent = 'Trình duyệt chỉ cho lấy vị trí trên https hoặc http://localhost. Hãy nhập địa chỉ hoặc bấm lên bản đồ.'; return; }
    status.textContent = 'Đang lấy vị trí...';
    navigator.geolocation.getCurrentPosition(g => route(g.coords.latitude, g.coords.longitude),
      () => { status.textContent = 'Không lấy được vị trí. Hãy nhập địa chỉ hoặc bấm lên bản đồ.'; },
      {enableHighAccuracy: true, timeout: 10000});
  };
  map.on('click', ev => { const c = ev.latlng.wrap(); route(c.lat, c.lng); });

  const num = (id, min = 0) => Math.max(min, parseFloat($id(id).value) || 0);
  const vnd = x => Math.round(x).toLocaleString('vi-VN') + ' đ';
  function calc() {
    const v = $id('c-vehicle').value;
    document.querySelectorAll('#cost-form [data-for]').forEach(el => el.hidden = !el.dataset.for.split(' ').includes(v));
    const km = num('c-km') * ($id('c-round').checked ? 2 : 1);
    const people = Math.floor(num('c-people', 1)), days = Math.floor(num('c-days', 1));
    // Xe máy chở tối đa 2 người, ô tô/taxi tính 4 khách mỗi xe
    const vehicles = Math.ceil(people / (v === 'bike' ? 2 : 4));
    const move = vehicles * km * (v === 'taxi' ? num('c-rate') : num('c-use') / 100 * num('c-fuel'));
    const rows = [
      [`Di chuyển (${km.toFixed(1)} km, ${vehicles} xe)`, move],
      ['Cầu đường, gửi xe', num('c-toll')],
      ['Ăn uống', num('c-food') * people * days],
      ['Vé tham quan', num('c-ticket') * people],
      [`Lưu trú (${days - 1} đêm)`, num('c-hotel') * Math.floor(num('c-rooms')) * (days - 1)],
    ];
    const total = rows.reduce((t, r) => t + r[1], 0);
    rows.push(['Tổng cộng', total], ['Mỗi người', total / people]);
    const t = $id('cost-out'); t.textContent = '';
    rows.forEach(([name, val], i) => {
      const tr = t.insertRow();
      tr.insertCell().textContent = name; tr.insertCell().textContent = vnd(val);
      if (i >= rows.length - 2) tr.style.fontWeight = '600';
    });
  }
  $id('c-vehicle').addEventListener('change', e => {
    $id('c-use').value = e.target.value === 'car' ? 7 : 2;
  });
  document.querySelector('#cost-form').addEventListener('input', calc);
  document.querySelector('#cost-form').addEventListener('change', calc);
  $id('c-round').addEventListener('change', calc);
  calc();
})();
</script>
