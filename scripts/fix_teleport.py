"""یک‌بار مصرف: حذف @teleport از ویوهای Livewire — مودال‌ها با position:fixed مستقیم رندر می‌شوند."""
import io
import glob

views = glob.glob('resources/views/livewire/admin/**/*.blade.php', recursive=True)
changed = 0

for p in views:
    src = io.open(p, encoding='utf-8').read()
    orig = src
    lines = src.split('\n')
    out = []
    for line in lines:
        stripped = line.strip()
        if stripped == "@teleport('body')" or stripped == '@teleport("body")':
            continue  # حذف خط teleport
        if stripped == '@endteleport':
            continue  # حذف خط پایان
        out.append(line)
    src = '\n'.join(out)
    if src != orig:
        io.open(p, 'w', encoding='utf-8', newline='\n').write(src)
        changed += 1
        print('patched', p)

print('total:', changed)
