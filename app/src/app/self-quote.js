import { useMemo, useState } from 'react';
import { Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import * as Linking from 'expo-linking';
import { router } from 'expo-router';
import { Btn, Card, Chip, Field, H2, Label, Loading, Muted, Row, Screen, notify, s } from '../components/ui';
import { api } from '../lib/api';
import { useAuth } from '../lib/auth';
import { useLoad } from '../lib/useLoad';
import { C, inr } from '../lib/theme';

const ROOMS = ['Kitchen', 'Hall / Living', 'Master bedroom', 'Bedroom 2', 'Kids room', 'Dining', 'Bathroom', 'Balcony', 'Office'];

// How to measure, per work category (shown under the L × W boxes)
const HOW = {
  'Modular kitchen': ['Running length (ft)', 'Height (ft)', 'Kitchen: counter ki total lambai × cabinet height (base + wall)'],
  'False ceiling': ['Room length (ft)', 'Room width (ft)', 'Ceiling: wall to wall length × width'],
  Paint: ['Wall length (ft)', 'Wall height (ft)', 'Paint: saari deewaron ki total lambai × height (ceiling alag line me L × W)'],
  'Tile work': ['Floor length (ft)', 'Floor width (ft)', 'Tiles: floor ki length × width'],
  UPVC: ['Window width (ft)', 'Window height (ft)', 'UPVC: har window/door ki width × height'],
  Wardrobe: ['Wardrobe width (ft)', 'Height (ft)', 'Wardrobe: front width × height'],
  'TV unit': ['Unit width (ft)', 'Height (ft)', 'TV unit: panel width × height'],
};
const TIER = { essential: 'Budget', premium: 'Popular', luxury: 'Premium', other: '' };

export default function SelfQuote() {
  const { user } = useAuth();
  const { data: rates } = useLoad('rates');
  const [lines, setLines] = useState([]);
  const [room, setRoom] = useState('Kitchen');
  const [cat, setCat] = useState('Modular kitchen');
  const [item, setItem] = useState(null);
  const [L, setL] = useState('');
  const [W, setW] = useState('');
  const [name, setName] = useState(user?.name || '');
  const [phone, setPhone] = useState(user?.phone || '');
  const [busy, setBusy] = useState(false);
  const [quote, setQuote] = useState(null);

  const items = useMemo(() => (rates?.items || []).filter((r) => +r.rate > 0), [rates]);
  const cats = useMemo(() => [...new Set(items.map((r) => r.category))], [items]);
  const how = HOW[cat] || ['Length (ft)', 'Width / height (ft)', ''];
  const area = (+L || 0) * (+W || 0);
  const totalSqft = lines.reduce((t, l) => t + l.qty, 0);

  const add = () => {
    if (!item) return notify('Kaam chuno', 'Pehle option chuno (jaise Kitchen — 25 Years).');
    if (!area) return notify('Measurement', 'Length aur width / height dono daalo (feet me).');
    setLines([...lines, { room, rate_item_id: item.id, name: item.name, length_ft: +L, width_ft: +W, qty: Math.round(area * 100) / 100 }]);
    setL('');
    setW('');
  };

  const view = async () => {
    if (!lines.length) return notify('Measurement', 'Kam se kam ek item add karo.');
    setBusy(true);
    try {
      const q = await api.post('self-quote', { name, phone, items: lines });
      setQuote(q);
    } catch (e) {
      notify('Error', e.message);
    } finally {
      setBusy(false);
    }
  };

  if (!rates) return <Screen back title="Apna quotation banao"><Loading /></Screen>;

  if (quote) {
    const byRoom = {};
    quote.items.forEach((it) => (byRoom[it.room] = byRoom[it.room] || []).push(it));
    return (
      <Screen back title="Your quotation" sub={`${quote.number} · ${quote.customer_name}`}>
        <Card style={{ backgroundColor: C.ink }}>
          <Text style={{ color: '#d8d2c6' }}>Total (GST {+quote.gst_percent}% included)</Text>
          <Text style={{ color: C.gold2, fontSize: 30, fontWeight: '800', marginTop: 2 }}>{inr(quote.total)}</Text>
          <Text style={{ color: '#a9a294', marginTop: 4, fontSize: 12.5 }}>{quote.note}</Text>
        </Card>
        {Object.entries(byRoom).map(([r, its]) => (
          <Card key={r}>
            <Text style={{ fontWeight: '800', color: C.ink, marginBottom: 4 }}>{r}</Text>
            {its.map((it, i) => (
              <View key={i} style={{ paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: '#f0ebe2' }}>
                <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                  <Text style={{ color: C.ink, flex: 1, paddingRight: 8 }}>{it.description}</Text>
                  <Text style={{ fontWeight: '700', color: C.ink }}>{inr(it.amount)}</Text>
                </View>
                <Muted>{+it.length_ft && +it.width_ft ? `${+it.length_ft} × ${+it.width_ft} ft = ` : ''}{+it.qty} {it.unit} × {inr(it.rate)}</Muted>
              </View>
            ))}
          </Card>
        ))}
        <Card>
          <Row left="Subtotal" right={inr(quote.subtotal)} />
          <Row left={`GST ${+quote.gst_percent}%`} right={inr(quote.gst)} />
          <Row left="Total" right={inr(quote.total)} bold style={{ borderBottomWidth: 0 }} />
        </Card>
        <Btn title="📐 Book FREE site visit for exact quote" onPress={() => router.push({ pathname: '/book-visit', params: { estimate: inr(quote.total) } })} />
        <View style={{ flexDirection: 'row', gap: 10, marginTop: 10 }}>
          <Btn kind="light" title="📄 PDF" onPress={() => Linking.openURL(quote.pdf_url)} style={{ flex: 1 }} />
          <Btn kind="light" title="✏️ Change" onPress={() => setQuote(null)} style={{ flex: 1 }} />
        </View>
        <Muted style={{ marginTop: 12 }}>Hamari team aapko jaldi call karegi. {quote.terms}</Muted>
      </Screen>
    );
  }

  return (
    <Screen back title="Apna quotation banao" sub="Measurement daalo, rate list se quotation">
      <Card>
        <H2>1. Room</H2>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap' }}>
          {ROOMS.map((r) => <Chip key={r} label={r} on={room === r} onPress={() => setRoom(r)} />)}
        </View>
        <H2 style={{ marginTop: 8 }}>2. Kaam</H2>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 6 }}>
          {cats.map((c) => <Chip key={c} label={c} on={cat === c} onPress={() => { setCat(c); setItem(null); }} />)}
        </ScrollView>
        {items.filter((r) => r.category === cat).map((r) => (
          <Pressable key={r.id} onPress={() => setItem(r)}
            style={{ padding: 10, borderRadius: 10, borderWidth: 1.5, borderColor: item?.id === r.id ? C.gold : C.line, backgroundColor: item?.id === r.id ? '#fff8ea' : '#fff', marginBottom: 6 }}>
            <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
              <Text style={{ fontWeight: '700', color: C.ink, flex: 1 }}>{r.name}{TIER[r.tier] ? `  · ${TIER[r.tier]}` : ''}</Text>
              <Text style={{ fontWeight: '700', color: C.gold }}>{inr(r.rate)}{r.rate_max ? '–' + inr(r.rate_max) : ''}/{r.unit}</Text>
            </View>
            {r.description ? <Muted numberOfLines={2}>{r.description}</Muted> : null}
          </Pressable>
        ))}
        <H2 style={{ marginTop: 8 }}>3. Measurement (feet)</H2>
        <View style={{ flexDirection: 'row', gap: 10 }}>
          <View style={{ flex: 1 }}><Field label={how[0]} value={L} onChangeText={setL} keyboardType="decimal-pad" placeholder="10" /></View>
          <View style={{ flex: 1 }}><Field label={how[1]} value={W} onChangeText={setW} keyboardType="decimal-pad" placeholder="8" /></View>
        </View>
        {how[2] ? <Muted style={{ marginTop: -4, marginBottom: 8 }}>{how[2]}</Muted> : null}
        {area ? <Text style={{ color: C.gold, fontWeight: '800', marginBottom: 8 }}>= {Math.round(area * 100) / 100} sq ft</Text> : null}
        <Btn kind="dark" title="+ Add to quotation" onPress={add} />
      </Card>

      {lines.length ? (
        <Card>
          <H2>Aapki list ({Math.round(totalSqft * 100) / 100} sq ft)</H2>
          {lines.map((l, i) => (
            <View key={i} style={{ flexDirection: 'row', alignItems: 'center', paddingVertical: 7, borderBottomWidth: 1, borderBottomColor: '#f0ebe2' }}>
              <View style={{ flex: 1 }}>
                <Text style={{ color: C.ink, fontWeight: '600' }}>{l.room} — {l.name}</Text>
                <Muted>{l.length_ft} × {l.width_ft} ft = {l.qty} sq ft</Muted>
              </View>
              <Pressable onPress={() => setLines(lines.filter((_, j) => j !== i))} hitSlop={10}><Text style={{ color: C.red, fontSize: 18 }}>✕</Text></Pressable>
            </View>
          ))}
        </Card>
      ) : null}

      <Card>
        <H2>4. Aapki details</H2>
        <Field label="Name" value={name} onChangeText={setName} placeholder="Your name" />
        <Label>Mobile number</Label>
        <TextInput style={[s.input, { marginBottom: 12 }]} value={phone} onChangeText={setPhone} keyboardType="phone-pad" maxLength={14} placeholder="98XXX XXXXX" placeholderTextColor="#a8a196" />
        <Btn title="View quotation" onPress={view} loading={busy} disabled={!lines.length || !name || phone.replace(/\D/g, '').length < 10} />
        <Muted style={{ marginTop: 8 }}>Quotation dekhne pe aapka naam aur mobile hamari team ko jayega, taaki free site visit fix ho sake.</Muted>
      </Card>
    </Screen>
  );
}
