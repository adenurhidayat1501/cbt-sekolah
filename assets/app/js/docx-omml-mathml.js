/**
 * SADUCI CBT - Word Equation (OMML <m:oMath>) to HTML5 MathML Converter
 * Mengubah rumus Microsoft Word (Insert -> Equation) menjadi MathML standar
 * sebelum dokumen .docx diproses oleh mammoth.js.
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.DocxOmmlMathML = factory();
  }
}(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  var W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
  var M_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/math';

  var KNOWN_FUNCTIONS = {
    sin: 1, cos: 1, tan: 1, csc: 1, sec: 1, cot: 1,
    arcsin: 1, arccos: 1, arctan: 1,
    sinh: 1, cosh: 1, tanh: 1, coth: 1,
    log: 1, ln: 1, lg: 1, lim: 1, max: 1, min: 1,
    det: 1, mod: 1, exp: 1, gcd: 1, lcm: 1,
    sup: 1, inf: 1, arg: 1, deg: 1
  };

  function localName(node) {
    if (!node) return '';
    return node.localName || String(node.nodeName || '').replace(/^.*:/, '');
  }

  function directChildren(node, targetName) {
    var out = [];
    if (!node || !node.childNodes) return out;
    for (var i = 0; i < node.childNodes.length; i++) {
      var ch = node.childNodes[i];
      if (ch.nodeType === 1 && (!targetName || localName(ch) === targetName)) {
        out.push(ch);
      }
    }
    return out;
  }

  function directChild(node, targetName) {
    if (!node || !node.childNodes) return null;
    for (var i = 0; i < node.childNodes.length; i++) {
      var ch = node.childNodes[i];
      if (ch.nodeType === 1 && localName(ch) === targetName) {
        return ch;
      }
    }
    return null;
  }

  function getAttrVal(prNode, childName, defaultVal) {
    if (!prNode) return defaultVal;
    var ch = directChild(prNode, childName);
    if (!ch) return defaultVal;
    var val = ch.getAttribute('m:val');
    if (val === null || val === undefined) val = ch.getAttribute('val');
    if ((val === null || val === undefined) && ch.getAttributeNS) {
      val = ch.getAttributeNS(M_NS, 'val');
    }
    if ((val === null || val === undefined) && ch.attributes) {
      for (var i = 0; i < ch.attributes.length; i++) {
        var a = ch.attributes[i];
        if (localName(a) === 'val') {
          val = a.value;
          break;
        }
      }
    }
    return (val === null || val === undefined) ? defaultVal : val;
  }

  function escapeXml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function wrapRow(inner) {
    if (!inner) return '<mrow></mrow>';
    return '<mrow>' + inner + '</mrow>';
  }

  function tokenizeMathText(text, isNormalText) {
    if (!text) return '';
    if (isNormalText) {
      return '<mtext>' + escapeXml(text) + '</mtext>';
    }

    var tokens = text.match(/\d+(?:[.,]\d+)?|[A-Za-z]+|\s+|[^\dA-Za-z\s]/g);
    if (!tokens) return '<mtext>' + escapeXml(text) + '</mtext>';

    var out = '';
    for (var i = 0; i < tokens.length; i++) {
      var tok = tokens[i];
      if (/^\s+$/.test(tok)) {
        continue;
      }
      if (/^\d+(?:[.,]\d+)?$/.test(tok)) {
        out += '<mn>' + escapeXml(tok) + '</mn>';
      } else if (/^[A-Za-z]+$/.test(tok)) {
        if (KNOWN_FUNCTIONS[tok.toLowerCase()]) {
          out += '<mi mathvariant="normal">' + escapeXml(tok) + '</mi>';
        } else if (tok.length === 1) {
          out += '<mi>' + escapeXml(tok) + '</mi>';
        } else {
          for (var j = 0; j < tok.length; j++) {
            out += '<mi>' + escapeXml(tok.charAt(j)) + '</mi>';
          }
        }
      } else if (/^[α-ωΑ-Ωϑϕϖϱϵ]$/.test(tok)) {
        out += '<mi>' + escapeXml(tok) + '</mi>';
      } else {
        var op = tok === '-' ? '&#x2212;' : escapeXml(tok);
        out += '<mo>' + op + '</mo>';
      }
    }
    return out;
  }

  function convertChildren(node) {
    var out = '';
    var children = directChildren(node);
    for (var i = 0; i < children.length; i++) {
      out += convertOmmlElement(children[i]);
    }
    return out;
  }

  function convertRun(node) {
    var rPr = directChild(node, 'rPr');
    var isNormal = rPr ? Boolean(directChild(rPr, 'nor')) : false;
    var sty = rPr ? getAttrVal(rPr, 'sty', '') : '';
    if (sty === 'p' || sty === 'b') {
      // tetap periksa teks; sty="p" biasanya plain text / fungsi
    }

    var textParts = [];
    var tNodes = directChildren(node, 't');
    for (var i = 0; i < tNodes.length; i++) {
      textParts.push(tNodes[i].textContent || '');
    }
    var txt = textParts.join('');
    if (!txt) return '';

    if (sty === 'p' && /^[A-Za-z]+$/.test(txt.trim())) {
      return '<mi mathvariant="normal">' + escapeXml(txt.trim()) + '</mi>';
    }
    return tokenizeMathText(txt, isNormal);
  }

  function convertWordRun(node) {
    var tNodes = directChildren(node, 't');
    var txt = '';
    for (var i = 0; i < tNodes.length; i++) {
      txt += tNodes[i].textContent || '';
    }
    return txt ? tokenizeMathText(txt, false) : '';
  }

  function convertOmmlElement(node) {
    if (!node || node.nodeType !== 1) return '';
    var name = localName(node);

    // Properti formatting bukan output konten
    if (name.slice(-2) === 'Pr' || name === 'ctrlPr') {
      return '';
    }

    if (name === 'r') {
      var ns = node.namespaceURI || '';
      if (ns === W_NS) {
        return convertWordRun(node);
      }
      return convertRun(node);
    }

    if (name === 'e' || name === 'num' || name === 'den' || name === 'sub' || name === 'sup' || name === 'lim' || name === 'fName' || name === 'deg') {
      return convertChildren(node);
    }

    if (name === 'f') {
      var fPr = directChild(node, 'fPr');
      var fType = getAttrVal(fPr, 'type', 'bar');
      var num = wrapRow(convertChildren(directChild(node, 'num')));
      var den = wrapRow(convertChildren(directChild(node, 'den')));
      if (fType === 'noBar') {
        return '<mfrac linethickness="0">' + num + den + '</mfrac>';
      }
      return '<mfrac>' + num + den + '</mfrac>';
    }

    if (name === 'rad') {
      var radPr = directChild(node, 'radPr');
      var degHide = getAttrVal(radPr, 'degHide', '0');
      var degNode = directChild(node, 'deg');
      var degHtml = degNode ? convertChildren(degNode) : '';
      var baseHtml = wrapRow(convertChildren(directChild(node, 'e')));
      if (degHide === '1' || !degHtml) {
        return '<msqrt>' + baseHtml + '</msqrt>';
      }
      return '<mroot>' + baseHtml + wrapRow(degHtml) + '</mroot>';
    }

    if (name === 'sSup') {
      var baseSup = wrapRow(convertChildren(directChild(node, 'e')));
      var supHtml = wrapRow(convertChildren(directChild(node, 'sup')));
      return '<msup>' + baseSup + supHtml + '</msup>';
    }

    if (name === 'sSub') {
      var baseSub = wrapRow(convertChildren(directChild(node, 'e')));
      var subHtml = wrapRow(convertChildren(directChild(node, 'sub')));
      return '<msub>' + baseSub + subHtml + '</msub>';
    }

    if (name === 'sSubSup') {
      var baseSS = wrapRow(convertChildren(directChild(node, 'e')));
      var subSS = wrapRow(convertChildren(directChild(node, 'sub')));
      var supSS = wrapRow(convertChildren(directChild(node, 'sup')));
      return '<msubsup>' + baseSS + subSS + supSS + '</msubsup>';
    }

    if (name === 'sPre') {
      var basePre = wrapRow(convertChildren(directChild(node, 'e')));
      var subPre = wrapRow(convertChildren(directChild(node, 'sub')));
      var supPre = wrapRow(convertChildren(directChild(node, 'sup')));
      return '<mmultiscripts>' + basePre + '<mprescripts/>' + subPre + supPre + '</mmultiscripts>';
    }

    if (name === 'd') {
      var dPr = directChild(node, 'dPr');
      var begChr = getAttrVal(dPr, 'begChr', '(');
      var endChr = getAttrVal(dPr, 'endChr', ')');
      var sepChr = getAttrVal(dPr, 'sepChr', ',');
      var elems = directChildren(node, 'e');
      var innerD = '';
      if (begChr !== '') {
        innerD += '<mo>' + escapeXml(begChr) + '</mo>';
      }
      for (var k = 0; k < elems.length; k++) {
        if (k > 0 && sepChr !== '') {
          innerD += '<mo>' + escapeXml(sepChr) + '</mo>';
        }
        innerD += wrapRow(convertChildren(elems[k]));
      }
      if (endChr !== '') {
        innerD += '<mo>' + escapeXml(endChr) + '</mo>';
      }
      return '<mrow>' + innerD + '</mrow>';
    }

    if (name === 'nary') {
      var nPr = directChild(node, 'naryPr');
      var chr = getAttrVal(nPr, 'chr', '\u222B');
      var limLoc = getAttrVal(nPr, 'limLoc', 'subSup');
      var subHide = getAttrVal(nPr, 'subHide', '0');
      var supHide = getAttrVal(nPr, 'supHide', '0');

      var nSub = subHide === '1' ? '' : convertChildren(directChild(node, 'sub'));
      var nSup = supHide === '1' ? '' : convertChildren(directChild(node, 'sup'));
      var nBody = wrapRow(convertChildren(directChild(node, 'e')));
      var opTag = '<mo largeop="true">' + escapeXml(chr) + '</mo>';

      var opExpr = opTag;
      if (limLoc === 'undOvr') {
        if (nSub && nSup) {
          opExpr = '<munderover>' + opTag + wrapRow(nSub) + wrapRow(nSup) + '</munderover>';
        } else if (nSub) {
          opExpr = '<munder>' + opTag + wrapRow(nSub) + '</munder>';
        } else if (nSup) {
          opExpr = '<mover>' + opTag + wrapRow(nSup) + '</mover>';
        }
      } else {
        if (nSub && nSup) {
          opExpr = '<msubsup>' + opTag + wrapRow(nSub) + wrapRow(nSup) + '</msubsup>';
        } else if (nSub) {
          opExpr = '<msub>' + opTag + wrapRow(nSub) + '</msub>';
        } else if (nSup) {
          opExpr = '<msup>' + opTag + wrapRow(nSup) + '</msup>';
        }
      }
      return '<mrow>' + opExpr + nBody + '</mrow>';
    }

    if (name === 'm') {
      var rows = directChildren(node, 'mr');
      var trs = '';
      for (var r = 0; r < rows.length; r++) {
        var cells = directChildren(rows[r], 'e');
        var tds = '';
        for (var c = 0; c < cells.length; c++) {
          tds += '<mtd>' + wrapRow(convertChildren(cells[c])) + '</mtd>';
        }
        trs += '<mtr>' + tds + '</mtr>';
      }
      return '<mtable>' + trs + '</mtable>';
    }

    if (name === 'eqArr') {
      var lines = directChildren(node, 'e');
      var lTrs = '';
      for (var li = 0; li < lines.length; li++) {
        lTrs += '<mtr><mtd>' + wrapRow(convertChildren(lines[li])) + '</mtd></mtr>';
      }
      return '<mtable columnalign="left">' + lTrs + '</mtable>';
    }

    if (name === 'limLow') {
      var llBase = wrapRow(convertChildren(directChild(node, 'e')));
      var llLim = wrapRow(convertChildren(directChild(node, 'lim')));
      return '<munder>' + llBase + llLim + '</munder>';
    }

    if (name === 'limUpp') {
      var luBase = wrapRow(convertChildren(directChild(node, 'e')));
      var luLim = wrapRow(convertChildren(directChild(node, 'lim')));
      return '<mover>' + luBase + luLim + '</mover>';
    }

    if (name === 'acc') {
      var accPr = directChild(node, 'accPr');
      var accChr = getAttrVal(accPr, 'chr', '\u0302');
      var accBase = wrapRow(convertChildren(directChild(node, 'e')));
      return '<mover accent="true">' + accBase + '<mo>' + escapeXml(accChr) + '</mo></mover>';
    }

    if (name === 'bar') {
      var barPr = directChild(node, 'barPr');
      var pos = getAttrVal(barPr, 'pos', 'top');
      var barBase = wrapRow(convertChildren(directChild(node, 'e')));
      if (pos === 'bot') {
        return '<munder accent="true">' + barBase + '<mo>_</mo></munder>';
      }
      return '<mover accent="true">' + barBase + '<mo>&#x00AF;</mo></mover>';
    }

    if (name === 'groupChr') {
      var gcPr = directChild(node, 'groupChrPr');
      var gcChr = getAttrVal(gcPr, 'chr', '\u23DF');
      var gcPos = getAttrVal(gcPr, 'pos', 'bot');
      var gcBase = wrapRow(convertChildren(directChild(node, 'e')));
      if (gcPos === 'top') {
        return '<mover>' + gcBase + '<mo>' + escapeXml(gcChr) + '</mo></mover>';
      }
      return '<munder>' + gcBase + '<mo>' + escapeXml(gcChr) + '</mo></munder>';
    }

    if (name === 'func') {
      var fNameHtml = wrapRow(convertChildren(directChild(node, 'fName')));
      var fArgHtml = wrapRow(convertChildren(directChild(node, 'e')));
      return '<mrow>' + fNameHtml + '<mo>&#x2061;</mo>' + fArgHtml + '</mrow>';
    }

    if (name === 'box') {
      return '<mrow>' + convertChildren(directChild(node, 'e')) + '</mrow>';
    }

    if (name === 'borderBox') {
      return '<menclose notation="box">' + wrapRow(convertChildren(directChild(node, 'e'))) + '</menclose>';
    }

    if (name === 'phant') {
      return '<mphantom>' + wrapRow(convertChildren(directChild(node, 'e'))) + '</mphantom>';
    }

    return convertChildren(node);
  }

  function ommlNodeToMathML(node) {
    if (!node) return '';
    var name = localName(node);
    var body = '';
    var isDisplay = false;

    if (name === 'oMathPara') {
      isDisplay = true;
      var mathChildren = directChildren(node, 'oMath');
      if (mathChildren.length <= 1) {
        body = mathChildren.length === 1 ? convertChildren(mathChildren[0]) : convertChildren(node);
      } else {
        var rows = '';
        for (var i = 0; i < mathChildren.length; i++) {
          rows += '<mtr><mtd>' + wrapRow(convertChildren(mathChildren[i])) + '</mtd></mtr>';
        }
        body = '<mtable>' + rows + '</mtable>';
      }
    } else {
      body = convertChildren(node);
    }

    if (!body) return '';
    var dispAttr = isDisplay ? ' display="inline"' : '';
    return '<span class="saduci-math"><math xmlns="http://www.w3.org/1998/Math/MathML"' + dispAttr + '>' + body + '</math></span>';
  }

  function isInsideOmmlPara(node) {
    var p = node ? node.parentNode : null;
    while (p) {
      if (p.nodeType === 1 && localName(p) === 'oMathPara') {
        return true;
      }
      p = p.parentNode;
    }
    return false;
  }

  function collectTopLevelMathNodes(doc) {
    var collected = [];
    function walk(node) {
      if (!node || node.nodeType !== 1) return;
      var name = localName(node);
      if (name === 'oMathPara') {
        collected.push(node);
        return;
      }
      if (name === 'oMath' && !isInsideOmmlPara(node)) {
        collected.push(node);
        return;
      }
      if (node.childNodes) {
        for (var i = 0; i < node.childNodes.length; i++) {
          walk(node.childNodes[i]);
        }
      }
    }
    walk(doc.documentElement);
    return collected;
  }

  async function preprocessDocxArrayBuffer(arrayBuffer, JSZipLib, DOMParserCtor, XMLSerializerCtor) {
    var Zip = JSZipLib || (typeof JSZip !== 'undefined' ? JSZip : null);
    var Parser = DOMParserCtor || (typeof DOMParser !== 'undefined' ? DOMParser : null);
    var Serializer = XMLSerializerCtor || (typeof XMLSerializer !== 'undefined' ? XMLSerializer : null);

    if (!Zip || !Parser || !Serializer) {
      return { arrayBuffer: arrayBuffer, mathMap: {}, count: 0 };
    }

    var zip = await Zip.loadAsync(arrayBuffer);
    var docEntry = zip.file('word/document.xml');
    if (!docEntry) {
      return { arrayBuffer: arrayBuffer, mathMap: {}, count: 0 };
    }

    var xmlText = await docEntry.async('string');
    if (xmlText.indexOf('oMath') === -1) {
      return { arrayBuffer: arrayBuffer, mathMap: {}, count: 0 };
    }

    var parser = new Parser();
    var doc = parser.parseFromString(xmlText, 'text/xml');
    var mathNodes = collectTopLevelMathNodes(doc);
    if (!mathNodes.length) {
      return { arrayBuffer: arrayBuffer, mathMap: {}, count: 0 };
    }

    var mathMap = {};
    var count = 0;

    for (var i = 0; i < mathNodes.length; i++) {
      var mNode = mathNodes[i];
      var mathHtml = ommlNodeToMathML(mNode);
      if (!mathHtml) continue;

      var token = '__SADUCI_MATH_' + count + '__';
      mathMap[token] = mathHtml;
      count++;

      var wRun = doc.createElementNS(W_NS, 'w:r');
      var wText = doc.createElementNS(W_NS, 'w:t');
      wText.appendChild(doc.createTextNode(token));
      wRun.appendChild(wText);

      if (mNode.parentNode) {
        mNode.parentNode.replaceChild(wRun, mNode);
      }
    }

    if (count === 0) {
      return { arrayBuffer: arrayBuffer, mathMap: {}, count: 0 };
    }

    var serializer = new Serializer();
    var patchedXml = serializer.serializeToString(doc);
    zip.file('word/document.xml', patchedXml);

    var outputType = (typeof Buffer !== 'undefined' && Buffer.isBuffer(arrayBuffer)) ? 'nodebuffer' : 'arraybuffer';
    var patchedBuffer = await zip.generateAsync({ type: outputType });

    return {
      arrayBuffer: patchedBuffer,
      mathMap: mathMap,
      count: count
    };
  }

  function restoreMathHtml(html, mathMap) {
    if (!html || !mathMap) return html;
    return String(html).replace(/__SADUCI_MATH_\d+__/g, function (token) {
      return mathMap[token] || token;
    });
  }

  return {
    ommlNodeToMathML: ommlNodeToMathML,
    preprocessDocxArrayBuffer: preprocessDocxArrayBuffer,
    restoreMathHtml: restoreMathHtml
  };
}));
