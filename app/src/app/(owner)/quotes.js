import { Text, View } from 'react-native';
import { router } from 'expo-router';
import { Btn, Card, Empty, Loading, Muted, Pill, Screen } from '../../components/ui';
import { useLoad } from '../../lib/useLoad';
import { C, inr } from '../../lib/theme';

export default function Quotes() {
  const { data, loading, reload } = useLoad('quotations');
  return (
    <Screen title="Quotations" sub="Built from the rate list" refreshing={loading} onRefresh={reload} right={<Btn small title="+ New" onPress={() => router.push('/new-quote')} />}>
      {!data && loading ? <Loading /> : null}
      {data && !data.quotations.length ? <Empty text="No quotations yet" /> : null}
      {(data?.quotations || []).map((q) => (
        <Card key={q.id} onPress={() => router.push(`/quotation/${q.id}`)}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
            <Text style={{ fontWeight: '800', color: C.ink, flex: 1 }}>{q.customer_name}</Text>
            <Text style={{ fontWeight: '800', color: C.ink }}>{inr(q.total)}</Text>
          </View>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', marginTop: 4 }}>
            <Muted>{q.number} · v{q.version}</Muted>
            <Pill status={q.status} />
          </View>
        </Card>
      ))}
    </Screen>
  );
}
