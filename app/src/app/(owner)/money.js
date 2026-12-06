import { Text, View } from 'react-native';
import * as Linking from 'expo-linking';
import { Btn, Card, H2, Loading, Muted, Row, Screen, Stat } from '../../components/ui';
import { useLoad } from '../../lib/useLoad';
import { C, inr, inrShort } from '../../lib/theme';

export default function Money() {
  const { data: d, loading, reload } = useLoad('owner/money');
  if (!d) return <Screen title="Money"><Loading /></Screen>;
  return (
    <Screen title="Money" sub={d.month_label} refreshing={loading} onRefresh={reload}>
      <View style={{ flexDirection: 'row', gap: 10 }}>
        <Stat label="Money in" value={inrShort(d.money_in)} />
        <Stat label="Money out" value={inrShort(d.money_out)} />
      </View>
      <Card>
        <H2>Collections due</H2>
        {d.collections_due.map((c) => <Row key={c.id} left={`${c.title} — ${c.name}${c.reference ? ' (UTR ' + c.reference + ')' : ''}`} right={inr(c.amount)} />)}
        {!d.collections_due.length ? <Muted>Nothing due</Muted> : null}
      </Card>
      <Card>
        <H2>Pay out</H2>
        {d.pay_out.map((p) => <Row key={p.id} left={p.vendor_name || p.note || 'Vendor'} right={inr(p.amount)} />)}
        <Row left="Worker wages (this week)" right={inr(d.wages_week)} />
      </Card>
      <Card>
        <H2>Expenses this month</H2>
        {d.office_expenses.map((e) => <Row key={e.category} left={e.category[0].toUpperCase() + e.category.slice(1)} right={inr(e.amount)} />)}
        {!d.office_expenses.length ? <Muted>None recorded</Muted> : null}
      </Card>
      <Muted style={{ textAlign: 'center' }}>Add expenses and confirm payments from the web admin panel.</Muted>
    </Screen>
  );
}
