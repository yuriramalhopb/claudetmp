import math, pathlib, colorsys, json

OUT = pathlib.Path('/tmp/claude-0/s/282526256087/scratchpad/build')
OUT.mkdir(exist_ok=True)
FONT = "font-family:'Liberation Sans',Arial,sans-serif"

def svg(w, h, body, extra=''):
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="100%" style="{FONT};{extra}">{body}</svg>'

def text(x, y, s, size=11, anchor='middle', fill='#222', weight='normal', extra=''):
    return f'<text x="{x}" y="{y}" font-size="{size}" text-anchor="{anchor}" fill="{fill}" font-weight="{weight}" {extra}>{s}</text>'

def hex2rgb(h):
    h = h.lstrip('#'); return tuple(int(h[i:i+2], 16) for i in (0, 2, 4))

def rgb2hex(c):
    return '#%02x%02x%02x' % tuple(max(0, min(255, int(round(v)))) for v in c)

def mix(a, b, t):
    A, B = hex2rgb(a), hex2rgb(b)
    return rgb2hex([A[i] * (1 - t) + B[i] * t for i in range(3)])

figs = []  # (title, caption, svg)

# ---------- 1. Círculo cromático RYB ----------
wheel = [('Amarelo', '#FFE500', 'P'), ('Amarelo-alaranjado', '#FFC000', 'T'), ('Laranja', '#FF8C00', 'S'),
         ('Vermelho-alaranjado', '#FF4D1A', 'T'), ('Vermelho', '#E3001B', 'P'), ('Vermelho-violeta', '#B0005E', 'T'),
         ('Violeta', '#6B2C91', 'S'), ('Azul-violeta', '#3B3BA8', 'T'), ('Azul', '#1F5FBF', 'P'),
         ('Azul-esverdeado', '#1496A0', 'T'), ('Verde', '#2EA043', 'S'), ('Amarelo-esverdeado', '#A8CC1F', 'T')]
cx, cy, R1, R0 = 260, 190, 140, 62
body = ''
for i, (nm, col, k) in enumerate(wheel):
    a0 = math.radians(-90 - 15 + i * 30); a1 = math.radians(-90 + 15 + i * 30)
    p = lambda r, a: (cx + r * math.cos(a), cy + r * math.sin(a))
    x0, y0 = p(R1, a0); x1, y1 = p(R1, a1); x2, y2 = p(R0, a1); x3, y3 = p(R0, a0)
    body += f'<path d="M{x0:.1f},{y0:.1f} A{R1},{R1} 0 0 1 {x1:.1f},{y1:.1f} L{x2:.1f},{y2:.1f} A{R0},{R0} 0 0 0 {x3:.1f},{y3:.1f} Z" fill="{col}" stroke="#fff" stroke-width="2"/>'
    am = math.radians(-90 + i * 30)
    lx, ly = p(R1 + 14, am)
    anchor = 'middle' if abs(math.cos(am)) < 0.3 else ('start' if math.cos(am) > 0 else 'end')
    lab = nm.replace('-', '-<tspan x="%d" dy="11">' % lx) + '</tspan>' if '-' in nm else nm
    body += text(lx, ly + 3, lab, 9.5, anchor)
    mx, my = p((R1 + R0) / 2, am)
    fillc = '#222' if col in ('#FFE500', '#FFC000', '#A8CC1F') else '#fff'
    body += text(mx, my + 4, k, 11, 'middle', fillc, 'bold')
body += f'<circle cx="{cx}" cy="{cy}" r="{R0-6}" fill="#fff" stroke="#bbb"/>'
body += text(cx, cy - 4, 'Complementares', 9.5, 'middle', '#444', 'bold') + text(cx, cy + 9, 'ficam opostas', 9.5, 'middle', '#444')
# complementary lines
for a, b in [(0, 6), (2, 8), (4, 10)]:
    pa = (cx + (R0 - 8) * math.cos(math.radians(-90 + a * 30)), cy + (R0 - 8) * math.sin(math.radians(-90 + a * 30)))
    pb = (cx + (R0 - 8) * math.cos(math.radians(-90 + b * 30)), cy + (R0 - 8) * math.sin(math.radians(-90 + b * 30)))
    body += f'<line x1="{pa[0]:.1f}" y1="{pa[1]:.1f}" x2="{pb[0]:.1f}" y2="{pb[1]:.1f}" stroke="#999" stroke-dasharray="3 3"/>'
body += text(470, 60, 'P = primária', 11, 'start', '#222', 'bold') + text(470, 76, 'vermelho, amarelo, azul', 10, 'start')
body += text(470, 100, 'S = secundária', 11, 'start', '#222', 'bold') + text(470, 116, 'laranja, verde, violeta', 10, 'start')
body += text(470, 140, 'T = terciária', 11, 'start', '#222', 'bold') + text(470, 156, 'primária + secundária vizinha', 10, 'start')
figs.append(('Círculo cromático (pigmento, RYB)', 'Doze cores: 3 primárias, 3 secundárias e 6 terciárias. Complementares: amarelo–violeta, laranja–azul, vermelho–verde.', svg(640, 380, body)))

# ---------- 2. Aditiva x subtrativa ----------
def circ(x, y, r, c, blend):
    return f'<circle cx="{x}" cy="{y}" r="{r}" fill="{c}" style="mix-blend-mode:{blend}"/>'
body = '<rect x="10" y="10" width="290" height="260" fill="#000" rx="6"/>'
body += circ(110, 110, 62, '#ff0000', 'screen') + circ(190, 110, 62, '#00ff00', 'screen') + circ(150, 175, 62, '#0000ff', 'screen')
body += text(155, 290, 'ADITIVA (luz): RGB', 12, 'middle', '#222', 'bold') + text(155, 305, 'soma → branco (telas)', 10.5)
body += text(80, 78, 'R', 14, 'middle', '#fff', 'bold') + text(222, 78, 'G', 14, 'middle', '#fff', 'bold') + text(150, 222, 'B', 14, 'middle', '#fff', 'bold')
body += text(150, 118, 'branco', 10, 'middle', '#000', 'bold') + text(150, 82, 'amarelo', 9.5, 'middle', '#000') + text(104, 160, 'magenta', 9.5, 'middle', '#fff') + text(198, 160, 'ciano', 9.5, 'middle', '#000')
body += '<rect x="340" y="10" width="290" height="260" fill="#fff" stroke="#ccc" rx="6"/>'
body += circ(440, 110, 62, '#00b7eb', 'multiply') + circ(520, 110, 62, '#ec008c', 'multiply') + circ(480, 175, 62, '#ffed00', 'multiply')
body += text(485, 290, 'SUBTRATIVA (pigmento): CMY', 12, 'middle', '#222', 'bold') + text(485, 305, 'mistura → escuro (impressão)', 10.5)
body += text(404, 80, 'C', 14, 'middle', '#fff', 'bold') + text(556, 80, 'M', 14, 'middle', '#fff', 'bold') + text(480, 225, 'Y', 14, 'middle', '#333', 'bold')
figs.append(('Síntese aditiva × subtrativa', 'Luz (RGB) soma e clareia; pigmento (CMY/CMYK) subtrai e escurece. Secundárias de uma são primárias da outra.', svg(640, 320, body)))

# ---------- 3. Itten: sete contrastes ----------
def panel(x, y, title, inner, w=190, h=120):
    return (f'<g transform="translate({x},{y})"><rect width="{w}" height="{h}" fill="#fafafa" stroke="#ccc" rx="4"/>' + inner +
            text(w / 2, h + 14, title, 10.5, 'middle', '#222', 'bold') + '</g>')
body = ''
body += panel(10, 10, '1. Cor em si', ''.join(f'<rect x="{15+i*58}" y="25" width="50" height="70" fill="{c}"/>' for i, c in enumerate(['#E3001B', '#FFE500', '#1F5FBF'])))
body += panel(220, 10, '2. Claro-escuro', ''.join(f'<rect x="{12+i*19}" y="20" width="19" height="80" fill="{rgb2hex([255-i*28.3]*3)}"/>' for i in range(9)))
body += panel(430, 10, '3. Quente-frio', '<rect x="15" y="20" width="80" height="80" fill="#FF6A00"/><rect x="95" y="20" width="80" height="80" fill="#1F5FBF"/>')
pairs = [('#E3001B', '#2EA043'), ('#1F5FBF', '#FF8C00'), ('#FFE500', '#6B2C91')]
body += panel(10, 160, '4. Complementares', ''.join(f'<rect x="{12+i*58}" y="20" width="26" height="80" fill="{a}"/><rect x="{38+i*58}" y="20" width="26" height="80" fill="{b}"/>' for i, (a, b) in enumerate(pairs)))
body += panel(220, 160, '5. Simultâneo (mesmo cinza)', '<rect x="12" y="20" width="82" height="80" fill="#E3001B"/><rect x="94" y="20" width="84" height="80" fill="#2EA043"/><rect x="40" y="48" width="28" height="24" fill="#808080"/><rect x="122" y="48" width="28" height="24" fill="#808080"/>')
body += panel(430, 160, '6. Qualidade (saturação)', '<rect x="12" y="20" width="82" height="80" fill="#E3001B"/><rect x="94" y="20" width="84" height="80" fill="#a8605f"/>' + text(53, 112, 'viva', 9, 'middle', '#555') + text(136, 112, 'apagada', 9, 'middle', '#555'))
body += panel(10, 310, '7. Quantidade (proporção)', '<rect x="12" y="20" width="40" height="80" fill="#FFE500"/><rect x="52" y="20" width="120" height="80" fill="#6B2C91"/>' + text(32, 112, '1', 10, 'middle', '#555') + text(112, 112, '3', 10, 'middle', '#555'), w=190)
body += f'<g transform="translate(220,310)">{text(0,10,"Goethe: amarelo 3 : laranja 4 : vermelho 6 :", 10, "start", "#444")}{text(0,24,"verde 6 : azul 8 : violeta 9 (valores de luz).", 10, "start", "#444")}{text(0,44,"Equilibrar cores = ajustar a extensão de cada uma.", 10, "start", "#444")}</g>'
figs.append(('Os sete contrastes de cor de Itten', 'Itten (Bauhaus): cor em si, claro-escuro, quente-frio, complementares, simultâneo, qualidade e quantidade.', svg(640, 460, body)))

# ---------- 4. Valor, tint/shade/tone ----------
body = text(10, 18, 'Escala de valor (claro → escuro)', 11, 'start', '#222', 'bold')
for i in range(9):
    v = 255 - i * 255 / 8
    body += f'<rect x="{10+i*68}" y="26" width="68" height="46" fill="{rgb2hex([v]*3)}" stroke="#bbb"/>'
    body += text(44 + i * 68, 90, str(i + 1), 10, 'middle', '#555')
base = '#1F5FBF'
body += text(10, 125, 'Matiz azul: tint (+ branco), puro, tone (+ cinza), shade (+ preto)', 11, 'start', '#222', 'bold')
row = [mix(base, '#ffffff', t) for t in (0.8, 0.6, 0.4, 0.2)] + [base] + [mix(base, '#808080', t) for t in (0.3, 0.6)] + [mix(base, '#000000', t) for t in (0.3, 0.6)]
labels = ['tint', 'tint', 'tint', 'tint', 'puro', 'tone', 'tone', 'shade', 'shade']
for i, (c, l) in enumerate(zip(row, labels)):
    body += f'<rect x="{10+i*68}" y="133" width="68" height="46" fill="{c}" stroke="#bbb"/>' + text(44 + i * 68, 196, l, 10, 'middle', '#555')
body += text(10, 225, 'Saturação (croma): do vivo ao acinzentado', 11, 'start', '#222', 'bold')
for i in range(9):
    body += f'<rect x="{10+i*68}" y="233" width="68" height="40" fill="{mix("#E3001B","#7f7f7f",i/8)}" stroke="#bbb"/>'
figs.append(('Valor, tint, shade, tone e saturação', 'Valor = claro/escuro. Branco gera tint; preto gera shade; cinza gera tone. Saturação (croma) = pureza da cor.', svg(640, 290, body)))

# ---------- 5. Gestalt ----------
def gpanel(x, y, title, inner, w=190, h=130):
    return (f'<g transform="translate({x},{y})"><rect width="{w}" height="{h}" fill="#fff" stroke="#ccc" rx="4"/>' + inner +
            text(w / 2, h + 14, title, 10.5, 'middle', '#222', 'bold') + '</g>')
body = ''
body += gpanel(10, 10, 'Proximidade', ''.join(f'<circle cx="{30+(i//3)*70+(i%3)*14}" cy="{40+j*26}" r="5" fill="#1F5FBF"/>' for i in range(6) for j in range(3)))
body += gpanel(220, 10, 'Semelhança', ''.join(f'<{"circle" if (i+j)%2==0 else "rect"} {"cx" if (i+j)%2==0 else "x"}="{30+i*25-(0 if (i+j)%2==0 else 5)}" {"cy" if (i+j)%2==0 else "y"}="{30+j*22-(0 if (i+j)%2==0 else 5)}" {"r=\"5\"" if (i+j)%2==0 else "width=\"10\" height=\"10\""} fill="{"#E3001B" if i%2==0 else "#1F5FBF"}"/>' for i in range(6) for j in range(4)))
body += gpanel(430, 10, 'Continuidade', '<path d="M15,100 C60,20 120,120 175,30" stroke="#222" fill="none" stroke-width="3"/><path d="M15,30 C60,100 120,20 175,100" stroke="#999" fill="none" stroke-width="3"/>')
body += gpanel(10, 175, 'Fechamento', '<circle cx="62" cy="65" r="38" fill="none" stroke="#222" stroke-width="3" stroke-dasharray="14 8"/><path d="M118,100 L150,28 L182,100" fill="none" stroke="#222" stroke-width="3" stroke-dasharray="14 8"/>')
vase = 'M70,10 C70,30 100,40 100,60 C100,80 78,85 78,105 L78,120 L112,120 L112,105 C112,85 90,80 90,60 C90,40 120,30 120,10 Z'
body += gpanel(220, 175, 'Figura-fundo (vaso de Rubin)', '<rect x="30" y="5" width="130" height="120" fill="#222"/><path d="M95,5 C95,28 128,38 128,62 C128,82 108,86 108,108 L108,125 L82,125 L82,108 C82,86 62,82 62,62 C62,38 95,28 95,5 Z" fill="#fff"/>')
body += gpanel(430, 175, 'Simetria / pregnância', '<rect x="25" y="25" width="60" height="80" fill="#6B2C91"/><rect x="105" y="25" width="60" height="80" fill="#6B2C91"/><line x1="95" y1="15" x2="95" y2="115" stroke="#999" stroke-dasharray="4 3"/>')
body += text(320, 350, '"O todo é diferente da soma das partes" (Wertheimer, Köhler, Koffka).', 10.5, 'middle', '#444')
figs.append(('Leis da Gestalt', 'Proximidade, semelhança, continuidade, fechamento, figura-fundo, simetria e pregnância (boa forma).', svg(640, 360, body)))

# ---------- 6. Perspectiva ----------
body = ''
# 1 ponto
body += '<g transform="translate(10,10)"><rect width="300" height="230" fill="#fff" stroke="#ccc"/><svg width="300" height="230" overflow="hidden">'
body += '<line x1="0" y1="95" x2="300" y2="95" stroke="#E3001B" stroke-dasharray="5 3"/>' + text(250, 88, 'horizonte', 9.5, 'middle', '#E3001B')
vp = (150, 95)
body += f'<circle cx="150" cy="95" r="3" fill="#E3001B"/>' + text(150, 112, 'PF', 9.5, 'middle', '#E3001B', 'bold')
fx0, fy0, fx1, fy1 = 95, 125, 195, 195
for (x, y) in [(fx0, fy0), (fx1, fy0), (fx1, fy1), (fx0, fy1)]:
    body += f'<line x1="{x}" y1="{y}" x2="{vp[0]+(x-vp[0])*0.55:.1f}" y2="{vp[1]+(y-vp[1])*0.55:.1f}" stroke="#555"/>'
body += f'<rect x="{fx0}" y="{fy0}" width="{fx1-fx0}" height="{fy1-fy0}" fill="rgba(31,95,191,.15)" stroke="#1F5FBF" stroke-width="2"/>'
sx = lambda x: vp[0] + (x - vp[0]) * 0.55
sy = lambda y: vp[1] + (y - vp[1]) * 0.55
body += f'<rect x="{sx(fx0):.1f}" y="{sy(fy0):.1f}" width="{(fx1-fx0)*0.55:.1f}" height="{(fy1-fy0)*0.55:.1f}" fill="none" stroke="#1F5FBF" stroke-width="1.5"/>'
body += '<rect x="0" y="206" width="300" height="24" fill="#fff"/>' + text(150, 222, '1 ponto de fuga (vista frontal)', 10.5, 'middle', '#222', 'bold') + '</svg></g>'
# 2 pontos
body += '<g transform="translate(330,10)"><rect width="300" height="230" fill="#fff" stroke="#ccc"/><svg width="300" height="230" overflow="hidden">'
body += '<line x1="0" y1="70" x2="300" y2="70" stroke="#E3001B" stroke-dasharray="5 3"/>'
V1, V2 = (-30, 70), (330, 70)
body += text(24, 62, 'PF1', 9.5, 'middle', '#E3001B', 'bold') + text(276, 62, 'PF2', 9.5, 'middle', '#E3001B', 'bold')
ex, tt, bb = 150, 100, 158
L, Rr = 105, 205
# vertical edges: x=ex (front), x=L (left), x=Rr (right); lines to VPs from front top/bottom
def on_line(vpt, p, x):
    t = (x - vpt[0]) / (p[0] - vpt[0]); return vpt[1] + (p[1] - vpt[1]) * t
ltop = on_line((300, 70) if False else V2, (ex, tt), L); lbot = on_line(V2, (ex, bb), L)
rtop = on_line(V1, (ex, tt), Rr); rbot = on_line(V1, (ex, bb), Rr)
body += f'<polygon points="{ex},{tt} {L},{ltop:.1f} {L},{lbot:.1f} {ex},{bb}" fill="rgba(31,95,191,.2)" stroke="#1F5FBF" stroke-width="2"/>'
body += f'<polygon points="{ex},{tt} {Rr},{rtop:.1f} {Rr},{rbot:.1f} {ex},{bb}" fill="rgba(227,0,27,.15)" stroke="#1F5FBF" stroke-width="2"/>'
body += f'<line x1="{ex}" y1="{tt}" x2="{V1[0]}" y2="{V1[1]}" stroke="#aaa" stroke-dasharray="2 3"/><line x1="{ex}" y1="{bb}" x2="{V1[0]}" y2="{V1[1]}" stroke="#aaa" stroke-dasharray="2 3"/>'
body += f'<line x1="{ex}" y1="{tt}" x2="{V2[0]}" y2="{V2[1]}" stroke="#aaa" stroke-dasharray="2 3"/><line x1="{ex}" y1="{bb}" x2="{V2[0]}" y2="{V2[1]}" stroke="#aaa" stroke-dasharray="2 3"/>'
body += '<rect x="0" y="206" width="300" height="24" fill="#fff"/>' + text(150, 222, '2 pontos de fuga (cubo pela aresta)', 10.5, 'middle', '#222', 'bold') + '</svg></g>'
# isométrica
c = 52; ang = math.radians(30)
ox, oy = 150, 130
def iso(x, y, z): return (ox + (x - y) * math.cos(ang) * c / 1.0, oy + (x + y) * math.sin(ang) * c / 1.0 - z * c)
pts = lambda lst: ' '.join(f'{iso(*p)[0]:.1f},{iso(*p)[1]:.1f}' for p in lst)
body += '<g transform="translate(10,260)"><rect width="300" height="230" fill="#fff" stroke="#ccc"/><svg width="300" height="230" overflow="hidden"><g transform="translate(0,-10)">'
body += f'<polygon points="{pts([(0,0,1),(1,0,1),(1,1,1),(0,1,1)])}" fill="rgba(255,229,0,.5)" stroke="#222" stroke-width="2"/>'
body += f'<polygon points="{pts([(0,1,1),(1,1,1),(1,1,0),(0,1,0)])}" fill="rgba(31,95,191,.35)" stroke="#222" stroke-width="2"/>'
body += f'<polygon points="{pts([(1,0,1),(1,1,1),(1,1,0),(1,0,0)])}" fill="rgba(227,0,27,.3)" stroke="#222" stroke-width="2"/>'
body += '</g>' + '<rect x="0" y="206" width="300" height="24" fill="#fff"/>' + text(150, 222, 'Isométrica: ângulos de 30°, sem convergência', 10.5, 'middle', '#222', 'bold') + '</svg></g>'
# atmosférica
body += '<g transform="translate(330,260)"><rect width="300" height="230" fill="#fff" stroke="#ccc"/><svg width="300" height="230" overflow="hidden">'
body += '<rect x="0" y="0" width="300" height="100" fill="#d8e4f2"/><rect x="0" y="100" width="300" height="130" fill="#e9e3d3"/>'
body += '<path d="M0,100 L60,70 L110,100 Z" fill="#b8c9de"/><path d="M80,100 L170,55 L250,100 Z" fill="#a3b9d3"/>'
body += '<path d="M-20,150 L60,95 L150,150 Z" fill="#6f8fb0"/><path d="M120,170 L230,90 L330,170 Z" fill="#35577d"/>'
body += '<path d="M-20,230 L100,130 L220,230 Z" fill="#1b2f48"/>'
body += '<rect x="0" y="206" width="300" height="24" fill="#fff"/>' + text(150, 222, 'Atmosférica: longe = menos contraste, mais azulado', 10.5, 'middle', '#222', 'bold') + '</svg></g>'
figs.append(('Representação do espaço bidimensional (perspectivas)', 'Linear (1 e 2 pontos de fuga), isométrica (sem convergência) e atmosférica (aérea).', svg(640, 500, body)))

# ---------- 7. Proporções do corpo ----------
H = 360  # total height for 7.5 heads
u = H / 7.5
x0 = 170
body = ''
top = 20
body += f'<line x1="40" y1="{top}" x2="40" y2="{top+H}" stroke="#999"/>'
for i in range(0, 8):
    y = top + i * u
    body += f'<line x1="36" y1="{y}" x2="300" y2="{y}" stroke="#ccc" stroke-dasharray="3 3"/>' + text(30, y + 4, str(i), 10, 'end', '#555')
y = top + 7.5 * u
body += f'<line x1="36" y1="{y}" x2="300" y2="{y}" stroke="#ccc" stroke-dasharray="3 3"/>' + text(30, y + 4, '7,5', 10, 'end', '#555', 'bold')
# head
body += f'<ellipse cx="{x0}" cy="{top+u*0.5}" rx="{u*0.33}" ry="{u*0.46}" fill="#f2d3b0" stroke="#222" stroke-width="2"/>'
# neck+torso
body += f'<path d="M{x0-8},{top+u*0.95} L{x0-8},{top+u*1.15} L{x0-52},{top+u*1.35} L{x0-44},{top+u*3.1} L{x0-28},{top+u*3.6} L{x0+28},{top+u*3.6} L{x0+44},{top+u*3.1} L{x0+52},{top+u*1.35} L{x0+8},{top+u*1.15} L{x0+8},{top+u*0.95} Z" fill="#9fc0e8" stroke="#222" stroke-width="2"/>'
# arms
body += f'<path d="M{x0-52},{top+u*1.35} L{x0-72},{top+u*3.0} L{x0-82},{top+u*4.05}" stroke="#222" stroke-width="14" stroke-linecap="round" fill="none"/><path d="M{x0-52},{top+u*1.35} L{x0-72},{top+u*3.0} L{x0-82},{top+u*4.05}" stroke="#9fc0e8" stroke-width="10" stroke-linecap="round" fill="none"/>'
body += f'<path d="M{x0+52},{top+u*1.35} L{x0+72},{top+u*3.0} L{x0+82},{top+u*4.05}" stroke="#222" stroke-width="14" stroke-linecap="round" fill="none"/><path d="M{x0+52},{top+u*1.35} L{x0+72},{top+u*3.0} L{x0+82},{top+u*4.05}" stroke="#9fc0e8" stroke-width="10" stroke-linecap="round" fill="none"/>'
# legs
body += f'<path d="M{x0-28},{top+u*3.6} L{x0-30},{top+u*5.6} L{x0-30},{top+u*7.35}" stroke="#222" stroke-width="22" stroke-linecap="round" fill="none"/>'
body += f'<path d="M{x0+28},{top+u*3.6} L{x0+30},{top+u*5.6} L{x0+30},{top+u*7.35}" stroke="#222" stroke-width="22" stroke-linecap="round" fill="none"/>'
body += f'<path d="M{x0-28},{top+u*3.6} L{x0-30},{top+u*5.6} L{x0-30},{top+u*7.35}" stroke="#7f9fc6" stroke-width="18" stroke-linecap="round" fill="none"/>'
body += f'<path d="M{x0+28},{top+u*3.6} L{x0+30},{top+u*5.6} L{x0+30},{top+u*7.35}" stroke="#7f9fc6" stroke-width="18" stroke-linecap="round" fill="none"/>'
notes = [(0.5, 'cabeça = 1 unidade (módulo)'), (1.0, 'queixo'), (2.0, 'mamilos (aprox. 2 cabeças)'), (3.0, 'umbigo / cintura (aprox. 3)'), (3.75, 'metade do corpo: púbis'), (5.5, 'joelhos (aprox. 5,5)'), (7.5, 'pés (7,5 cabeças)')]
for k, s in notes:
    yy = top + k * u
    body += f'<line x1="205" y1="{yy}" x2="300" y2="{yy}" stroke="#E3001B" stroke-width="0.8"/>' + text(305, yy + 3, s, 10, 'start', '#333')
body += text(330, 408, 'Cânone idealizado: 8 cabeças (Policleto, Lisipo). Médio real: 7 a 7,5.', 10, 'middle', '#444')
body += text(330, 423, 'Criança: cabeça proporcionalmente maior (recém-nascido ≈ 4 cabeças).', 10, 'middle', '#444')
figs.append(('Proporções do corpo humano (esquema)', 'Adulto ≈ 7,5 cabeças; metade do corpo no púbis. Esquema simplificado para estudo, não anatomia detalhada.', svg(640, 430, body)))

# ---------- 8. Fases de Lowenfeld ----------
body = ''
pw, ph = 118, 150
def lp(i, title, age, inner):
    x = 8 + i * (pw + 4)
    return (f'<g transform="translate({x},10)"><rect width="{pw}" height="{ph}" fill="#fff" stroke="#ccc" rx="4"/>' + inner +
            '</g>' + text(x + pw / 2, ph + 26, title, 10, 'middle', '#222', 'bold') + text(x + pw / 2, ph + 40, age, 9.5, 'middle', '#555'))
# garatuja
body += lp(0, 'Garatuja', '2 a 4 anos', '<path d="M20,110 C10,40 60,30 50,90 S90,130 85,50 S105,20 100,100 C95,125 40,140 30,70 C25,30 70,15 90,60" stroke="#1F5FBF" stroke-width="3" fill="none" stroke-linecap="round"/>')
# pre-esquematica: girino + objetos soltos
body += lp(1, 'Pré-esquemática', '4 a 7 anos', '<circle cx="40" cy="45" r="14" fill="none" stroke="#E3001B" stroke-width="2.5"/><line x1="40" y1="59" x2="40" y2="95" stroke="#E3001B" stroke-width="2.5"/><line x1="40" y1="95" x2="30" y2="125" stroke="#E3001B" stroke-width="2.5"/><line x1="40" y1="95" x2="52" y2="125" stroke="#E3001B" stroke-width="2.5"/><line x1="40" y1="70" x2="22" y2="85" stroke="#E3001B" stroke-width="2.5"/><line x1="40" y1="70" x2="58" y2="85" stroke="#E3001B" stroke-width="2.5"/><circle cx="92" cy="30" r="10" fill="none" stroke="#e0a800" stroke-width="2.5"/><rect x="78" y="95" width="26" height="22" fill="none" stroke="#2EA043" stroke-width="2.5"/><path d="M78,95 L91,80 L104,95" fill="none" stroke="#2EA043" stroke-width="2.5"/>')
# esquematica: linha de base + faixa de ceu
body += lp(2, 'Esquemática', '7 a 9 anos', '<rect x="0" y="0" width="118" height="30" fill="#bcd7f5"/><line x1="0" y1="112" x2="118" y2="112" stroke="#2EA043" stroke-width="4"/><rect x="62" y="70" width="40" height="42" fill="none" stroke="#222" stroke-width="2.5"/><path d="M62,70 L82,50 L102,70" fill="none" stroke="#222" stroke-width="2.5"/><circle cx="28" cy="70" r="9" fill="none" stroke="#E3001B" stroke-width="2.5"/><rect x="21" y="80" width="14" height="22" fill="none" stroke="#E3001B" stroke-width="2.5"/><line x1="24" y1="102" x2="24" y2="112" stroke="#E3001B" stroke-width="2.5"/><line x1="32" y1="102" x2="32" y2="112" stroke="#E3001B" stroke-width="2.5"/>' + text(59, 128, 'linha de base', 8.5, 'middle', '#2EA043'))
# realismo nascente
body += lp(3, 'Realismo nascente', '9 a 12 anos', '<rect x="0" y="0" width="118" height="55" fill="#cfe3f7"/><rect x="0" y="55" width="118" height="95" fill="#d9e8c9"/><circle cx="38" cy="62" r="9" fill="#f2d3b0" stroke="#222" stroke-width="1.5"/><path d="M28,72 L48,72 L52,105 L24,105 Z" fill="#9fc0e8" stroke="#222" stroke-width="1.5"/><line x1="32" y1="105" x2="30" y2="130" stroke="#222" stroke-width="2"/><line x1="44" y1="105" x2="46" y2="130" stroke="#222" stroke-width="2"/><rect x="70" y="75" width="36" height="34" fill="#e8c9a0" stroke="#222" stroke-width="1.5"/><path d="M66,75 L88,55 L110,75 Z" fill="#c75b3a" stroke="#222" stroke-width="1.5"/><rect x="82" y="92" width="10" height="17" fill="#7a4a2a"/><rect x="74" y="82" width="8" height="8" fill="#bcd7f5" stroke="#222"/>')
# pseudo-naturalismo: esfera sombreada e cubo
body += lp(4, 'Pseudo-naturalismo', '12 a 14 anos', '<defs><radialGradient id="sph" cx="35%" cy="35%" r="70%"><stop offset="0" stop-color="#fff"/><stop offset="1" stop-color="#274a7a"/></radialGradient></defs><circle cx="42" cy="55" r="26" fill="url(#sph)"/><ellipse cx="50" cy="86" rx="28" ry="6" fill="rgba(0,0,0,.25)"/><polygon points="62,110 96,110 96,136 62,136" fill="#d9d9d9" stroke="#222"/><polygon points="62,110 72,100 106,100 96,110" fill="#f2f2f2" stroke="#222"/><polygon points="96,110 106,100 106,126 96,136" fill="#9a9a9a" stroke="#222"/>')
body += text(320, 232, 'Depois: fase da decisão (14 a 17 anos): autocrítica e crise do "não sei desenhar".', 10.5, 'middle', '#444')
body += text(320, 250, 'As idades são aproximadas; cultura e experiência influenciam o ritmo.', 10.5, 'middle', '#444')
figs.append(('Fases do desenho infantil (Lowenfeld)', 'Garatuja, pré-esquemática, esquemática, realismo nascente e pseudo-naturalismo (esquemas ilustrativos).', svg(640, 265, body)))

# ---------- 9. Composição ----------
def cp(x, y, title, inner, w=190, h=130):
    return (f'<g transform="translate({x},{y})"><rect width="{w}" height="{h}" fill="#fff" stroke="#999"/>' + inner +
            text(w / 2, h + 14, title, 10.5, 'middle', '#222', 'bold') + '</g>')
body = ''
thirds = ''.join(f'<line x1="{190*i/3}" y1="0" x2="{190*i/3}" y2="130" stroke="#bbb"/><line x1="0" y1="{130*i/3}" x2="190" y2="{130*i/3}" stroke="#bbb"/>' for i in (1, 2))
dots = ''.join(f'<circle cx="{190*a/3}" cy="{130*b/3}" r="5" fill="#E3001B"/>' for a in (1, 2) for b in (1, 2))
body += cp(10, 10, 'Regra dos terços', thirds + dots + '<circle cx="127" cy="43" r="14" fill="#1F5FBF"/>')
# golden rectangle subdivisions
gw = 188; gh = gw / 1.618
gx, gy, ww, hh = 1, 1, gw, gh
g = ''
cols = ['#ffe9a8', '#cfe3f7', '#f7cfd0', '#d6efd0', '#e6d6f0', '#fff0c9']
for i in range(6):
    if i % 4 == 0:
        s = hh; rect = (gx, gy, s, s); gx += s; ww -= s
    elif i % 4 == 1:
        s = ww; rect = (gx, gy, s, s); gy += s; hh -= s
    elif i % 4 == 2:
        s = hh; rect = (gx + ww - s, gy, s, s); ww -= s
    else:
        s = ww; rect = (gx, gy + hh - s, s, s); hh -= s
    g += f'<rect x="{rect[0]:.1f}" y="{rect[1]:.1f}" width="{rect[2]:.1f}" height="{rect[2]:.1f}" fill="{cols[i]}" stroke="#555"/>'
body += cp(220, 10, 'Seção áurea (1 : 1,618)', f'<g transform="translate(0,{(130-gh)/2:.1f})">{g}</g>')
body += cp(430, 10, 'Triangular (estável)', '<polygon points="95,18 40,108 150,108" fill="rgba(31,95,191,.25)" stroke="#1F5FBF" stroke-width="2"/><circle cx="95" cy="45" r="9" fill="#E3001B"/><circle cx="65" cy="95" r="9" fill="#e0a800"/><circle cx="125" cy="95" r="9" fill="#2EA043"/>')
body += cp(10, 175, 'Diagonal (dinâmica)', '<line x1="10" y1="120" x2="180" y2="10" stroke="#1F5FBF" stroke-width="2"/><circle cx="40" cy="98" r="10" fill="#E3001B"/><circle cx="95" cy="62" r="7" fill="#e0a800"/><circle cx="150" cy="28" r="5" fill="#2EA043"/>')
body += cp(220, 175, 'Circular / radial', '<circle cx="95" cy="65" r="48" fill="none" stroke="#1F5FBF" stroke-width="2"/><circle cx="95" cy="65" r="24" fill="none" stroke="#1F5FBF" stroke-width="2"/>' + ''.join(f'<line x1="95" y1="65" x2="{95+48*math.cos(math.radians(a)):.1f}" y2="{65+48*math.sin(math.radians(a)):.1f}" stroke="#999"/>' for a in range(0, 360, 45)) + '<circle cx="95" cy="65" r="7" fill="#E3001B"/>')
body += cp(430, 175, 'Equilíbrio assimétrico', '<line x1="95" y1="20" x2="95" y2="110" stroke="#bbb" stroke-dasharray="4 3"/><rect x="30" y="45" width="60" height="55" fill="#1F5FBF"/><rect x="118" y="75" width="26" height="25" fill="#E3001B"/><polygon points="95,115 85,125 105,125" fill="#555"/>')
figs.append(('Esquemas de composição', 'Terços, seção áurea (subdivisão em quadrados), triangular, diagonal, circular e assimétrica equilibrada.', svg(640, 340, body)))

# ---------- 10. Triangular ----------
body = '<polygon points="320,40 70,300 570,300" fill="#f6f1e1" stroke="#1a3a6b" stroke-width="3"/>'
body += text(320, 28, 'LER (apreciação, leitura de imagem)', 12.5, 'middle', '#1a3a6b', 'bold')
body += text(100, 324, 'FAZER (produção artística)', 12.5, 'middle', '#1a3a6b', 'bold')
body += text(570, 324, 'CONTEXTUALIZAR', 12.5, 'middle', '#1a3a6b', 'bold') + text(570, 338, '(história, cultura, sociedade)', 10.5, 'middle', '#444')
body += text(320, 170, 'Abordagem Triangular', 14, 'middle', '#1a3a6b', 'bold') + text(320, 189, 'Ana Mae Barbosa', 11, 'middle', '#333') + text(320, 204, '(MAC-USP, anos 1980–90)', 10.5, 'middle', '#333')
body += text(320, 235, 'Sem ordem obrigatória:', 10.5, 'middle', '#333') + text(320, 249, 'as três ações se entrecruzam', 10.5, 'middle', '#333')
body += text(320, 366, 'Fontes: Escuelas al Aire Libre (México) · Critical Studies (Inglaterra) · DBAE (EUA)', 10, 'middle', '#555')
figs.append(('Abordagem Triangular', 'Fazer, ler e contextualizar: três ações inter-relacionadas, sem sequência obrigatória.', svg(640, 380, body)))

# ---------- HTML ----------
css = """
@page { size: A4; margin: 16mm 14mm; }
body { font-family:'Liberation Sans',Arial,sans-serif; color:#111; }
h1 { font-size:18pt; color:#1a3a6b; border-bottom:2px solid #1a3a6b; padding-bottom:4px; }
.intro { font-size:10pt; margin-bottom:10px; }
.fig { break-inside:avoid; margin:0 0 14px 0; }
.fig h2 { font-size:12pt; color:#1a3a6b; margin:0 0 2px 0; }
.fig p { font-size:9.5pt; margin:0 0 4px 0; color:#333; }
.fig .box { border:1px solid #ddd; padding:4px; border-radius:4px; }
"""
html = f'<html><head><meta charset="utf-8"><style>{css}</style><title>Prancha de Diagramas</title></head><body>'
html += '<h1>Prancha de Diagramas — Professor B (Artes)</h1><p class="intro">Diagramas de apoio ao Resumo Aprofundado: cor, percepção (Gestalt), espaço, proporção, desenvolvimento do desenho, composição e Abordagem Triangular. Esquemas didáticos feitos para estudo (não são reproduções de obras).</p>'
for i, (t, cap, s) in enumerate(figs, 1):
    html += f'<div class="fig"><h2>Figura {i}. {t}</h2><p>{cap}</p><div class="box">{s}</div></div>'
html += '</body></html>'
(OUT / 'diagramas.html').write_text(html, encoding='utf-8')
json.dump([[str(OUT / 'diagramas.html'), '10_Prancha_de_Diagramas.pdf', 'Prancha de Diagramas — Professor B (Artes)']], open(OUT / 'jobs_diag.json', 'w'), ensure_ascii=False)
print('figs', len(figs))
