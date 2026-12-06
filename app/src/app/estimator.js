import { useState } from 'react';
import { Text, View } from 'react-native';
import { router } from 'expo-router';
import { Btn, Card, Chip, Label, Muted, Row, Screen, notify } from '../components/ui';
import { api } from '../lib/api';
import { C, inr } from '../lib/theme';

const HOMES = ['1BHK', '2BHK', '3BHK', 'Villa'];
const NEEDS = [['kitchen', 'Kitchen'], ['wardrobe', 'Wardrobes'], ['tv_unit', 'TV unit'], ['ceiling', 'False ceiling'], ['paint', 'Painting'], ['tiles', 'Tiles']];
const TIERS = [['essential', 'Essential'], ['premium', 'Premium'], ['luxury', 'Luxury']];

export default function Estimator() {
  const [home, setHome] = useState('2BHK');
  const [needs, setNeeds] = useState(['kitchen', 'wardrobe']);
  const [tier, setTier] = useState('premium');
  const [res, setRes] = useState(null);
  const [busy, setBusy] = useState(false);
  const toggle = (k) => setNeeds((n) => (n.includes(k) ? n.filter((x) => x !== k) : [...n, k]));
  const calc = async () => {
    setBusy(true);
    try { setRes(await api.post('estimate', { home_type: home, needs, tier })); } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  return (
    <Screen back title="Cost estimator" sub="Get a quick idea in 1 minute">
      <Card>
        <Label>Home type</Label>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap' }}>{HOMES.map((h) => <Chip key={h} label={h} on={home === h} onPress={() => { setHome(h); setRes(null); }} />)}</View>
        <Label style={{ marginTop: 8 }}>What do you need?</Label>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap' }}>{NEEDS.map(([k, l]) => <Chip key={k} label={l} on={needs.includes(k)} onPress={() => { toggle(k); setRes(null); }} />)}</View>
        <Label style={{ marginTop: 8 }}>Finish</Label>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap' }}>{TIERS.map(([k, l]) => <Chip key={k} label={l} on={tier === k} onPress={() => { setTier(k); setRes(null); }} />)}</View>
        <Btn title="Calculate" onPress={calc} loading={busy} disabled={!needs.length} style={{ marginTop: 6 }} />
      </Card>
      {res ? (
        <Card style={{ alignItems: 'stretch' }}>
          <Muted style={{ textAlign: 'center' }}>Estimated budget</Muted>
          <Text style={{ fontSize: 28, fontWeight: '800', color: C.gold, textAlign: 'center', marginVertical: 6 }}>{res.label}</Text>
          {res.lines.map((l) => <Row key={l.need} left={`${l.item} · ~${l.area_sqft} sq ft`} right={inr(l.amount_min)} />)}
          <Muted style={{ marginTop: 8, textAlign: 'center' }}>{res.note}</Muted>
          <Btn title="Get exact quote — free visit" style={{ marginTop: 12 }}
            onPress={() => router.push({ pathname: '/book-visit', params: { home_type: home, needs: needs.join(','), estimate: res.label, budget_min: res.min, budget_max: res.max } })} />
        </Card>
      ) : null}
    </Screen>
  );
}
