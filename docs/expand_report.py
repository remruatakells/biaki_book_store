from html import escape
from pathlib import Path
import re

ROOT = Path(__file__).resolve().parent
REPORT_MD = ROOT / 'Biaki_Book_Store_Project_Documentation.md'
REPORT_HTML = ROOT / 'Biaki_Book_Store_Project_Documentation.html'
EXPANSIONS = ROOT / 'expanded_report_sections.md'


def inline(text):
    text = escape(text)
    text = re.sub(r'`([^`]+)`', r'<code>\1</code>', text)
    text = re.sub(r'\*\*(.+?)\*\*', r'<strong>\1</strong>', text)
    text = re.sub(r'\*(.+?)\*', r'<em>\1</em>', text)
    text = re.sub(r'!\[([^]]*)\]\(([^)]+)\)', r'<img alt="\1" src="\2">', text)
    return text


def render(markdown):
    lines = markdown.strip().splitlines()
    html = []
    paragraph = []
    list_type = None
    table = []

    def flush_paragraph():
        if paragraph:
            html.append('<p>' + inline(' '.join(paragraph)) + '</p>')
            paragraph.clear()

    def flush_list():
        nonlocal list_type
        if list_type:
            html.append(f'</{list_type}>')
            list_type = None

    def flush_table():
        if not table:
            return
        rows = [row for row in table if not re.fullmatch(r'\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)+\|?', row)]
        parsed = [[cell.strip() for cell in row.strip().strip('|').split('|')] for row in rows]
        if parsed:
            html.append('<table><thead><tr>' + ''.join(f'<th>{inline(c)}</th>' for c in parsed[0]) + '</tr></thead><tbody>')
            for row in parsed[1:]:
                html.append('<tr>' + ''.join(f'<td>{inline(c)}</td>' for c in row) + '</tr>')
            html.append('</tbody></table>')
        table.clear()

    for line in lines:
        s = line.strip()
        if s == '<!-- pagebreak -->':
            flush_paragraph(); flush_list(); flush_table(); html.append('<div class="pagebreak"></div>'); continue
        if not s:
            flush_paragraph(); flush_list(); flush_table(); continue
        if s.startswith('|'):
            flush_paragraph(); flush_list(); table.append(s); continue
        flush_table()
        if s.startswith('#'):
            flush_paragraph(); flush_list()
            count = len(s) - len(s.lstrip('#'))
            title = inline(s[count:].strip())
            tag = 'h1' if count == 1 else 'h2' if count == 2 else 'h3'
            html.append(f'<{tag}>{title}</{tag}>')
            continue
        if re.match(r'^[-*] ', s):
            flush_paragraph()
            if list_type != 'ul':
                flush_list(); html.append('<ul>'); list_type = 'ul'
            html.append('<li>' + inline(s[2:]) + '</li>')
            continue
        if re.match(r'^\d+\. ', s):
            flush_paragraph()
            if list_type != 'ol':
                flush_list(); html.append('<ol>'); list_type = 'ol'
            html.append('<li>' + inline(re.sub(r'^\d+\. ', '', s)) + '</li>')
            continue
        flush_list()
        if s.startswith('![', 0):
            flush_paragraph(); html.append('<p>' + inline(s) + '</p>'); continue
        paragraph.append(s)
    flush_paragraph(); flush_list(); flush_table()
    return ''.join(html)


def main():
    md = REPORT_MD.read_text(encoding='utf-8')
    html = REPORT_HTML.read_text(encoding='utf-8')
    source = EXPANSIONS.read_text(encoding='utf-8')
    chunks = re.split(r'(?=<!-- INSERT BEFORE: )', source)
    for chunk in chunks:
        if not chunk.strip():
            continue
        match = re.match(r'<!-- INSERT BEFORE: (.+?) -->\s*', chunk)
        if not match:
            raise ValueError('Every expansion section must begin with an INSERT BEFORE marker.')
        anchor = match.group(1)
        body = chunk[match.end():].strip()
        first_heading = next((line[2:].strip() for line in body.splitlines() if line.startswith('## ')), None)
        md_anchor = anchor
        md_position = md.find(md_anchor)
        if md_position < 0:
            raise ValueError(f'Markdown insertion point not found: {anchor}')
        heading_text = anchor.lstrip('# ').strip()
        html_anchor = f'>{escape(heading_text)}</h1>'
        html_position = html.find(html_anchor)
        if html_position < 0:
            raise ValueError(f'HTML insertion point not found: {heading_text}')
        md_heading = f'## {first_heading}' if first_heading else ''
        html_heading = f'<h2>{escape(first_heading)}</h2>' if first_heading else ''
        if md_heading and md_heading in md:
            start = md.index(md_heading)
            end = md.index(md_anchor, start)
            md = md[:start] + body + '\n\n' + md[end:]
        else:
            md = md[:md_position] + body + '\n\n' + md[md_position:]
        if html_heading and html_heading in html:
            start = html.index(html_heading)
            end = html.index(html_anchor, start)
            html = html[:start] + render(body) + html[end:]
        else:
            html = html[:html_position] + render(body) + html[html_position:]

    # Build a complete first-level contents list from the report headings.
    chapter_entries = []
    for line in md.splitlines():
        if line.startswith('# CHAPTER '):
            chapter_entries.append((1, line[2:].strip()))
        elif line.startswith('## ') and line[3:].strip() != 'BCA MINOR PROJECT':
            chapter_entries.append((2, line[3:].strip()))
    toc_md = '# CONTENTS\n\n' + '\n'.join('- ' + ('Chapter ' + item.removeprefix('CHAPTER ').split(':', 1)[0] + ': ' + item.split(':', 1)[1].strip() if level == 1 and ':' in item else item) for level, item in chapter_entries)
    toc_html = render(toc_md)
    md_start = md.index('# CONTENTS')
    md_end = md.index('# CHAPTER 1:', md_start)
    md = md[:md_start] + toc_md + '\n\n---\n\n' + md[md_end:]
    html_start = html.index('<h1>CONTENTS</h1>')
    html_end = html.index('<div class="pagebreak"></div>', html_start)
    html = html[:html_start] + toc_html + html[html_end:]
    REPORT_MD.write_text(md, encoding='utf-8')
    REPORT_HTML.write_text(html, encoding='utf-8')
    print('Expanded report source and contents updated.')


if __name__ == '__main__':
    main()
