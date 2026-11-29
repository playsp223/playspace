#!/usr/bin/env python3
"""Monta palco/index.html (a página completa, para hospedar) a partir de palco/palco.html (o miolo, que também é a prévia).

O miolo tem duas partes separadas pela linha "<!-- corpo -->": o que vai no <head> (título, descrição, fontes, estilo)
e o que vai no <body>. Uso:  python3 tools/build_palco.py
"""
import os, sys

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ORIGEM = os.path.join(RAIZ, 'palco', 'palco.html')
DESTINO = os.path.join(RAIZ, 'palco', 'index.html')
MARCA = '<!-- corpo -->'

def montar():
    miolo = open(ORIGEM, encoding='utf-8').read()
    if MARCA not in miolo:
        sys.exit('Falta a linha "%s" em palco/palco.html' % MARCA)
    cabeca, corpo = miolo.split(MARCA, 1)
    cabeca = '\n'.join(l for l in cabeca.strip().splitlines() if 'claude:viewport-fit-sides' not in l)
    pagina = ('<!doctype html>\n<html lang="pt-BR">\n<head>\n<meta charset="utf-8">\n'
              '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">\n'
              '<meta name="theme-color" content="#120D10">\n'
              + cabeca + '\n</head>\n<body>\n' + corpo.strip() + '\n</body>\n</html>\n')
    open(DESTINO, 'w', encoding='utf-8').write(pagina)
    return len(pagina)

if __name__ == '__main__':
    print('palco/index.html: %d bytes' % montar())
