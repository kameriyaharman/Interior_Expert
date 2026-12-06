import { Pressable, ScrollView, Text, View } from 'react-native';
import { router } from 'expo-router';
import { Btn, Card, H2, Muted, Screen } from '../../components/ui';
import DesignCard from '../../components/DesignCard';
import { useAuth } from '../../lib/auth';
import { useLoad } from '../../lib/useLoad';
import { C, ROOM_ICONS } from '../../lib/theme';

const ROOMS = [
  ['kitchen', 'Kitchen'],
  ['wardrobe', 'Wardrobe'],
  ['living', 'Living'],
  ['bedroom', 'Bedroom'],
  ['ceiling', 'Ceiling'],
  ['office', 'Office'],
];

export default function Home() {
  const { user, config } = useAuth();
  const { data, reload, loading } = useLoad('designs');
  const first = (user?.name || '').split(' ')[0];
  return (
    <Screen title={`Hi ${first || 'there'} 👋`} sub={config?.company_name || 'Interior Expert'} refreshing={loading} onRefresh={reload}
      right={<Pressable onPress={() => router.push('/(customer)/project')}><Text style={{ fontSize: 20 }}>🔔</Text></Pressable>}>
      {config?.offer_text ? (
        <View style={{ backgroundColor: C.ink, borderRadius: 14, padding: 16, marginBottom: 14 }}>
          <Text style={{ color: C.gold2, fontWeight: '800', fontSize: 15 }}>🎉 {config.offer_text}</Text>
        </View>
      ) : null}
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', marginHorizontal: -5 }}>
        {ROOMS.map(([k, label]) => (
          <Pressable key={k} onPress={() => router.push({ pathname: '/(customer)/designs', params: { room: k } })} style={{ width: '33.33%', padding: 5 }}>
            <Card style={{ alignItems: 'center', marginBottom: 0, paddingVertical: 16 }}>
              <Text style={{ fontSize: 26 }}>{ROOM_ICONS[k]}</Text>
              <Text style={{ fontWeight: '700', marginTop: 6, color: C.ink }}>{label}</Text>
            </Card>
          </Pressable>
        ))}
      </View>
      <Card style={{ marginTop: 14, backgroundColor: '#fff8ea', borderColor: C.gold }} onPress={() => router.push('/self-quote')}>
        <Text style={{ fontWeight: '800', fontSize: 16, color: C.ink }}>📐 Apna quotation banao</Text>
        <Muted>Room ka measurement daalo, turant room-wise quotation dekho (GST ke saath)</Muted>
      </Card>
      <Btn title="📐 Book FREE site visit" onPress={() => router.push('/book-visit')} />
      <Card style={{ marginTop: 14 }} onPress={() => router.push('/estimator')}>
        <Text style={{ fontWeight: '800', fontSize: 16, color: C.ink }}>🧮 Cost estimator</Text>
        <Muted>Get a quick idea of your budget in 1 minute</Muted>
      </Card>
      <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: 6 }}>
        <H2 style={{ marginBottom: 0 }}>Design ideas</H2>
        <Pressable onPress={() => router.push('/(customer)/designs')}><Text style={{ color: C.gold, fontWeight: '700' }}>See all →</Text></Pressable>
      </View>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginTop: 10, marginHorizontal: -4 }}>
        {(data?.designs || []).slice(0, 8).map((d) => (
          <View key={d.id} style={{ width: 170, paddingHorizontal: 4 }}>
            <DesignCard d={d} />
          </View>
        ))}
      </ScrollView>
    </Screen>
  );
}
