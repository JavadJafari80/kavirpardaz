"""یک‌بار مصرف: wrap کردن ویوهای پنل کاربری در یک root واحد (الزام Livewire)."""
import io
import glob

views = glob.glob('resources/views/livewire/account/*.blade.php')

for p in views:
    src = io.open(p, encoding='utf-8').read()
    stripped = src.strip()
    if stripped.startswith('<div') and stripped.endswith('</div>') and stripped.count('<div') - stripped.count('</div>') == 0:
        # فقط وقتی root اول، div والد همه بقیه است — بررسی ساده: اگر خط اول <div ...> و خط آخر </div> و تعداد متوازن است،
        # ممکن است درست باشد؛ اما چون موتور Livewire خطا داد، همه را wrap می‌کنیم با outer div جدید.
        pass
    if stripped.startswith('<!--acc-root-->'):
        continue

    new = '<!--acc-root-->\n<div>\n' + src + '\n</div>\n'
    io.open(p, 'w', encoding='utf-8', newline='\n').write(new)
    print('wrapped', p)
