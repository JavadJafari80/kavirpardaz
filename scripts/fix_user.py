import io

p = 'tests/Feature/Account/AccountAccessTest.php'
src = io.open(p, encoding='utf-8').read()
src = src.replace('$emptyUser = AppModelsSER::CREATE([', '$emptyUser = \App\Models\User::create([')
io.open(p, 'w', encoding='utf-8', newline='\n').write(src)
print('fixed')
