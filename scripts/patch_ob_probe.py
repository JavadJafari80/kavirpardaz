"""موقت: پروب سطح output buffer در تست."""
import io

p = 'tests/Feature/Account/AccountAccessTest.php'
src = io.open(p, encoding='utf-8').read()

old = "        $this->actingAs($this->userA)->get(route('account.invoices.pdf', $quote))->assertOk();"
new = ("        fwrite(STDERR, 'OB-before-pdf: ' . ob_get_level() . \"\\n\");\n"
       "        $this->actingAs($this->userA)->get(route('account.invoices.pdf', $quote))->assertOk();\n"
       "        fwrite(STDERR, 'OB-after-pdf: ' . ob_get_level() . \"\\n\");")

assert old in src
src = src.replace(old, new)

old2 = "        $this->actingAs($this->userA)->get(route('account.invoices.show', $quote))->assertOk();"
new2 = ("        fwrite(STDERR, 'OB-before-show: ' . ob_get_level() . \"\\n\");\n"
        "        $this->actingAs($this->userA)->get(route('account.invoices.show', $quote))->assertOk();\n"
        "        fwrite(STDERR, 'OB-after-show: ' . ob_get_level() . \"\\n\");")
assert old2 in src
src = src.replace(old2, new2)

io.open(p, 'w', encoding='utf-8', newline='\n').write(src)
print('probes in')
