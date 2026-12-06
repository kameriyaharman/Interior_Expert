import { Image, Text, View } from 'react-native';
import { router } from 'expo-router';
import { Card } from './ui';
import { C, ROOM_ICONS } from '../lib/theme';

export function DesignImage({ d, height = 110, radius = 10 }) {
  if (d.image) return <Image source={{ uri: d.image }} style={{ width: '100%', height, borderRadius: radius, backgroundColor: '#e9e2d6' }} resizeMode="cover" />;
  return (
    <View style={{ width: '100%', height, borderRadius: radius, backgroundColor: '#e9e2d6', alignItems: 'center', justifyContent: 'center' }}>
      <Text style={{ fontSize: height > 150 ? 64 : 40 }}>{ROOM_ICONS[d.room_type] || '🏠'}</Text>
    </View>
  );
}

export default function DesignCard({ d }) {
  return (
    <Card style={{ padding: 8 }} onPress={() => router.push(`/design/${d.id}`)}>
      <DesignImage d={d} />
      <Text style={{ fontWeight: '700', color: C.ink, marginTop: 8 }} numberOfLines={1}>{d.title}</Text>
      {d.from_label ? <Text style={{ color: C.gold, fontWeight: '700', fontSize: 12.5, marginTop: 2 }}>{d.from_label}</Text> : null}
    </Card>
  );
}
