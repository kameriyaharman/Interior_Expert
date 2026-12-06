import { useEffect, useState } from 'react';
import { ScrollView, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Chip, Empty, ErrorBox, Loading, Screen } from '../../components/ui';
import DesignCard from '../../components/DesignCard';
import { useLoad } from '../../lib/useLoad';

const FILTERS = [['all', 'All'], ['kitchen', 'Kitchen'], ['wardrobe', 'Wardrobe'], ['living', 'Living'], ['bedroom', 'Bedroom'], ['ceiling', 'Ceiling'], ['office', 'Office']];

export default function Designs() {
  const params = useLocalSearchParams();
  const [room, setRoom] = useState(params.room || 'all');
  useEffect(() => { if (params.room) setRoom(params.room); }, [params.room]);
  const { data, error, loading, reload } = useLoad(`designs?room=${room}`);
  return (
    <Screen title="Design ideas" sub={data ? `${data.count} designs` : ' '} refreshing={loading} onRefresh={reload}>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 8 }}>
        {FILTERS.map(([k, l]) => <Chip key={k} label={l} on={room === k} onPress={() => setRoom(k)} />)}
      </ScrollView>
      <ErrorBox error={error} onRetry={reload} />
      {loading && !data ? <Loading /> : null}
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', marginHorizontal: -5 }}>
        {(data?.designs || []).map((d) => (
          <View key={d.id} style={{ width: '50%', paddingHorizontal: 5 }}><DesignCard d={d} /></View>
        ))}
      </View>
      {data && !data.designs.length ? <Empty text="No designs in this category yet" /> : null}
    </Screen>
  );
}
