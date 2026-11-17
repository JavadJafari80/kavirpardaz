"""موقت: پروب داخل کنترلر PDF."""
import io

p = 'app/Http/Controllers/Account/AccountInvoiceController.php'
src = io.open(p, encoding='utf-8').read()

src = src.replace(
    "        abort_unless($account->findQuoteFor($request->user(), $quote), 404);",
    "        fwrite(STDERR, 'CTRL-start: ' . ob_get_level() . \"\\n\");\n"
    "        abort_unless($account->findQuoteFor($request->user(), $quote), 404);")

src = src.replace(
    "        $html = view('pdf.quote', [",
    "        fwrite(STDERR, 'CTRL-after-load: ' . ob_get_level() . \"\\n\");\n"
    "        $html = view('pdf.quote', [")

src = src.replace(
    "        $filename = 'quote-'.$quote->quote_number.'.html';",
    "        fwrite(STDERR, 'CTRL-after-view: ' . ob_get_level() . \"\\n\");\n"
    "        $filename = 'quote-'.$quote->quote_number.'.html';")

io.open(p, 'w', encoding='utf-8', newline='\n').write(src)
print('ctrl probes in')
