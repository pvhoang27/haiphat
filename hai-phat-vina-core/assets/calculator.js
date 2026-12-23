(() => {
  'use strict';
  const format = (value) => value.toLocaleString('vi-VN', {maximumFractionDigits: 1});
  document.querySelectorAll('[data-hpv-calc]').forEach((root) => {
    const part = (name) => root.querySelector(`[data-calc="${name}"]`);
    const plan = part('plan');
    let summary = '';
    const update = () => {
      const length = part('length').valueAsNumber;
      const width = part('width').valueAsNumber;
      const roll = Number(root.querySelector('fieldset input:checked').value);
      const valid = [length, width].every((value) => value > 0 && value <= 500);
      part('send').hidden = !valid;
      if (!valid) {
        part('metres').textContent = '…';
        part('note').textContent = 'Nhập chiều dài và chiều rộng từ 0,5 đến 500m.';
        plan.replaceChildren();
        summary = '';
        return;
      }
      const area = length * width;
      const metres = Math.ceil(area * 1.1 / roll * 10 - 1e-9) / 10;
      const rolls = Math.ceil(metres / 50);
      part('metres').textContent = `${format(metres)}m`;
      part('roll').textContent = `${roll}m`;
      part('note').textContent = `Mặt bằng ${format(area)}m², ${metres > 45 && metres <= 50 ? 'vừa 1 cuộn 50m' : rolls === 1 ? 'dưới 1 cuộn 50m' : `cần ${format(rolls)} cuộn 50m`}.`;
      summary = `Mặt bằng ${format(length)} × ${format(width)}m (${format(area)}m²), khổ bạt ${roll}m, ước tính ${format(metres)}m dài.`;
      // Drawn to scale: each strip is one run of the roll along the length.
      const scale = Math.max(length, width * 1.45);
      plan.style.width = `${length / scale * 100}%`;
      plan.style.aspectRatio = `${length} / ${width}`;
      const strips = Math.min(Math.ceil(width / roll - 1e-9), 60);
      plan.replaceChildren(...Array.from({length: strips}, (_, index) => {
        const strip = document.createElement('i');
        strip.style.flexGrow = String(Math.min(roll, width - index * roll));
        return strip;
      }));
    };
    root.addEventListener('input', update);
    part('send').addEventListener('click', () => {
      const message = document.querySelector('.quote-form [name="hpv_message"]');
      if (!message || !summary) return;
      // Replace an earlier estimate, but keep anything the visitor typed.
      const typed = message.value.split('\n').filter((line) => !line.startsWith('Mặt bằng ')).join('\n').trim();
      message.value = typed ? `${summary}\n${typed}` : summary;
      message.dispatchEvent(new Event('input', {bubbles: true}));
    });
    update();
  });
})();
